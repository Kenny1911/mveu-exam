<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity]
#[ORM\Table(name: 'orders')]
final class Order
{
    private function __construct(
        #[ORM\Id]
        #[ORM\Column(type: UuidType::NAME)]
        public Uuid $id,
        #[ORM\ManyToOne(targetEntity: User::class)]
        #[ORM\JoinColumn(nullable: false)]
        public User $customer,
        #[ORM\Column(type: Types::DATE_IMMUTABLE)]
        public \DateTimeImmutable $date,
        #[ORM\Column]
        public OrderStatus $status,
        #[ORM\Column(enumType: Service::class)]
        public Service $service,
        #[ORM\Column(enumType: PayType::class)]
        public PayType $payType,
        #[ORM\Column(type: Types::TEXT)]
        public string $comment,
        #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
        public \DateTimeImmutable $createdAt,
        #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
        public \DateTimeImmutable $updatedAt,
    ) {}

    public static function new(
        Uuid $id,
        User $customer,
        \DateTimeImmutable $date,
        Service $service,
        PayType $payType,
        \DateTimeImmutable $timestamp,
    ): self {
        return new self(
            id: $id,
            customer: $customer,
            date: $date,
            status: OrderStatus::NEW,
            service: $service,
            payType: $payType,
            comment: '',
            createdAt: $timestamp,
            updatedAt: $timestamp,
        );
    }

    public function changeStatus(OrderStatus $status, \DateTimeImmutable $timestamp): void
    {
        $this->status = $status;
        $this->updatedAt = $timestamp;
    }

    /**
     * @param non-empty-string $comment
     */
    public function comment(string $comment, \DateTimeImmutable $timestamp): void
    {
        if ($this->status === OrderStatus::NEW) {
            throw new \LogicException('You can not comment new order.');
        }

        if ('' !== $this->comment) {
            throw new \LogicException('Order already commented.');
        }

        $this->comment = $comment;
        $this->updatedAt = $timestamp;
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getCustomer(): User
    {
        return $this->customer;
    }

    public function getDate(): \DateTimeImmutable
    {
        return $this->date;
    }

    public function getStatus(): OrderStatus
    {
        return $this->status;
    }

    public function getService(): Service
    {
        return $this->service;
    }

    public function getPayType(): PayType
    {
        return $this->payType;
    }

    public function getComment(): string
    {
        return $this->comment;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): \DateTimeImmutable
    {
        return $this->updatedAt;
    }
}
