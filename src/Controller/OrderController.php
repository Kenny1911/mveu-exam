<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Order;
use App\Entity\OrderStatus;
use App\Entity\PayType;
use App\Entity\Service;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Uid\Uuid;
use Symfony\Component\Validator\Constraints as Assert;

#[Route(path: '/order')]
final class OrderController extends AbstractController
{
    #[Route(name: 'app_order_list')]
    public function list(
        EntityManagerInterface $em,
        #[MapQueryParameter] int $page = 1,
        #[MapQueryParameter] int $limit = 10,
    ): Response {
        $user = $this->getUser() ?? throw $this->createAccessDeniedException();

        $page = max($page, 1);
        $limit = max($limit, 1);
        $offset = ($page - 1) * $limit;

        $count = $em->getRepository(Order::class)->count([]);
        $orders = $em->getRepository(Order::class)->findBy(
            criteria: ['customer' => $user],
            orderBy: ['date' => 'DESC'],
            limit: $limit,
            offset: $offset,
        );

        $nextPage = $page * $limit < $count ? $page + 1 : null;
        $prevPage = $page > 1 ? $page - 1 : null;

        return $this->render('page/order/list.html.twig', ['orders' => $orders, 'nextPage' => $nextPage, 'prevPage' => $prevPage, 'limit' => $limit]);
    }

    #[Route(path: '/new', name: 'app_order_new')]
    public function newOrder(Request $request, EntityManagerInterface $em): Response
    {
        $user = $this->getUser() ?? throw $this->createAccessDeniedException();
        \assert($user instanceof User);

        $form = $this->createFormBuilder()
            ->add('service', EnumType::class, [
                'required' => true,
                'label' => 'Помещение',
                'class' => Service::class,
                'choice_label' => 'title',
            ])
            ->add('orderTimestamp', DateType::class, [
                'required' => true,
                'label' => 'Дата',
                'input' => 'datetime_immutable',
                'constraints' => [
                    new Assert\NotBlank(),
                    new Assert\Range(min: new \DateTimeImmutable()),
                ]
            ])
            ->add('payType', EnumType::class, [
                'required' => true,
                'label' => 'Способ оплаты',
                'class' => PayType::class,
                'choice_label' => 'title',
            ])
            ->add('submit', SubmitType::class, ['label' => 'Забронировать'])
            ->getForm();
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $order = Order::new(
                id: Uuid::v7(),
                customer: $user,
                date: $form->get('orderTimestamp')->getData(),
                service: $form->get('service')->getData(),
                payType: $form->get('payType')->getData(),
                timestamp: new \DateTimeImmutable(),
            );
            $em->persist($order);
            $em->flush();
            $this->addFlash('success', 'Бронирование успешно создано');

            return $this->redirectToRoute('app_order_list');
        }

        return $this->render('page/order/new.html.twig', ['form' => $form->createView()]);
    }

    #[Route(path: '/{id}/comment', name: 'app_order_comment', requirements: ['id' => Requirement::UUID])]
    public function commentOrder(Request $request, EntityManagerInterface $em, Uuid $id): Response
    {
        $user = $this->getUser() ?? throw $this->createAccessDeniedException();
        \assert($user instanceof User);

        $order = $em->getRepository(Order::class)->find($id) ?? throw $this->createNotFoundException('Заявка не найдена.');

        if ($order->getCustomer() !== $user) {
            throw $this->createAccessDeniedException();
        }

        if ($order->getStatus() === OrderStatus::NEW) {
            throw $this->createAccessDeniedException('Вы не можете комментировать новую заявку.');
        }

        $form = $this->createFormBuilder()
            ->add('comment', TextareaType::class, [
                'required' => true,
                'label' => 'Комментарий',
            ])
            ->add('submit', SubmitType::class, [
                'label' => 'Оставить комментарий',
            ])
            ->getForm();
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $order->comment(
                comment: $form->get('comment')->getData(),
                timestamp: new \DateTimeImmutable(),
            );
            $em->persist($order);
            $em->flush();
            $this->addFlash('success', 'Комментарий оставлен');

            return $this->redirectToRoute('app_order_list');
        }

        return $this->render('page/order/comment.html.twig', ['form' => $form->createView()]);
    }
}
