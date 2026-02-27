<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Order;
use App\Entity\OrderStatus;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Uid\Uuid;
use Symfony\Component\Validator\Constraints as Assert;

#[Route(path: '/admin')]
final class AdminController extends AbstractController
{
    #[Route(name: 'app_admin_order_list')]
    public function bookingList(
        EntityManagerInterface $em,
        #[MapQueryParameter] int $page = 1,
        #[MapQueryParameter] int $limit = 10,
    ): Response {
        $page = max($page, 1);
        $limit = max($limit, 1);
        $offset = ($page - 1) * $limit;

        $count = $em->getRepository(Order::class)->count([]);
        $orders = $em->getRepository(Order::class)->findBy(
            criteria: [],
            orderBy: ['createdAt' => 'DESC'],
            limit: $limit,
            offset: $offset,
        );

        $nextPage = $page * $limit < $count ? $page + 1 : null;
        $prevPage = $page > 1 ? $page - 1 : null;

        return $this->render('page/admin/order-list.html.twig', ['orders' => $orders, 'nextPage' => $nextPage, 'prevPage' => $prevPage, 'limit' => $limit]);
    }

    #[Route(path: '/order/{id}', name: 'app_admin_order', requirements: ['id' => Requirement::UUID])]
    public function booking(Uuid $id, Request $request, EntityManagerInterface $em): Response
    {
        $order = $em->getRepository(Order::class)->find($id) ?? throw $this->createNotFoundException();

        $form = $this->createFormBuilder()
            ->add('status', EnumType::class, [
                'required' => true,
                'label' => 'Статус',
                'class' => OrderStatus::class,
                'choice_label' => 'title',
                'constraints' => [new Assert\NotBlank()],
                'data' => $order->getStatus(),
            ])
            ->add('submit', SubmitType::class, ['label' => 'Сменить статус'])
            ->getForm();
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $status = $form->get('status')->getData();
            \assert($status instanceof OrderStatus);

            $order->changeStatus(
                status: $status,
                timestamp: new \DateTimeImmutable(),
            );
            $em->persist($order);
            $em->flush();

            $this->addFlash('success', 'Статус заявки изменен',);

            return $this->redirectToRoute('app_admin_order', ['id' => $id]);
        }

        return $this->render('page/admin/order.html.twig', [
            'order' => $order,
            'form' => $form->createView(),
        ]);
    }
}
