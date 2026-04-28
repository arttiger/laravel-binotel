<?php

declare(strict_types=1);

namespace Binotel\Laravel\Services;

use Binotel\Laravel\Contracts\BinotelClient;
use Binotel\Laravel\Data\Customer;
use Binotel\Laravel\Data\Label;

/**
 * Сервіс для категорії customers/* — CRUD клієнтів CRM.
 */
final readonly class CustomerService
{
    public function __construct(private BinotelClient $client) {}

    /**
     * @return list<Customer>
     */
    public function all(): array
    {
        return $this->mapCustomers(
            $this->client->post('customers/list', [])['customerData'] ?? []
        );
    }

    /**
     * @param  list<string> $customerIds
     * @return list<Customer>
     */
    public function takeById(array $customerIds): array
    {
        $response = $this->client->post('customers/take-by-id', [
            'customerID' => array_values(array_map(strval(...), $customerIds)),
        ]);

        return $this->mapCustomers($response['customerData'] ?? []);
    }

    /**
     * @return list<Customer>
     */
    public function takeByLabel(string $labelId): array
    {
        $response = $this->client->post('customers/take-by-label', [
            'labelID' => $labelId,
        ]);

        return $this->mapCustomers($response['customerData'] ?? []);
    }

    /**
     * @return list<Customer>
     */
    public function search(string $subject): array
    {
        $response = $this->client->post('customers/search', [
            'subject' => $subject,
        ]);

        return $this->mapCustomers($response['customerData'] ?? []);
    }

    /**
     * Створення клієнта. Приймає DTO або асоціативний масив.
     *
     * @param  Customer|array<string,mixed> $data
     * @return array<string,mixed> повна відповідь Binotel (для отримання customerID, що згенерувався)
     */
    public function create(Customer|array $data): array
    {
        $payload = $data instanceof Customer ? $data->toCreatePayload() : $data;

        return $this->client->post('customers/create', $payload);
    }

    /**
     * Оновлення клієнта. `id` обов'язковий.
     *
     * @param  array<string,mixed> $data
     * @return array<string,mixed>
     */
    public function update(string $id, array $data): array
    {
        return $this->client->post('customers/update', ['id' => $id] + $data);
    }

    /**
     * @param  list<string> $customerIds
     * @return array<string,mixed>
     */
    public function delete(array $customerIds): array
    {
        return $this->client->post('customers/delete', [
            'customerID' => array_values(array_map(strval(...), $customerIds)),
        ]);
    }

    /**
     * @return list<Label>
     */
    public function labels(): array
    {
        $response = $this->client->post('customers/listOfLabels', []);
        $list = is_array($response['listOfLabels'] ?? null) ? $response['listOfLabels'] : [];

        $result = [];
        foreach ($list as $entry) {
            if (is_array($entry)) {
                $result[] = Label::fromArray($entry);
            }
        }

        return $result;
    }

    /**
     * @param  mixed $raw
     * @return list<Customer>
     */
    private function mapCustomers(mixed $raw): array
    {
        if (! is_array($raw)) {
            return [];
        }

        $result = [];
        foreach ($raw as $entry) {
            if (is_array($entry)) {
                $result[] = Customer::fromArray($entry);
            }
        }

        return $result;
    }
}
