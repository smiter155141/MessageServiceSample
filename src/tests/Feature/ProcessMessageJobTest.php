<?php

namespace Tests\Feature;

use App\Enums\DeliveryTaskStatus;
use App\Enums\MessageStatus;
use App\Enums\SystemEnvironment;
use App\Jobs\ProcessEndpointJob;
use App\Jobs\ProcessMessageJob;
use App\Models\DeliveryEndpoint;
use App\Models\DeliveryGroup;
use App\Models\DeliveryTask;
use App\Models\Message;
use App\Models\System;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class ProcessMessageJobTest extends TestCase
{
    use RefreshDatabase;

    /**
     * 一則訊息有多個不同端點時，應分別派送 Job。
     */
    public function test_message_job_dispatches_one_job_for_each_endpoint(): void
    {
        Queue::fake();

        $endpointA = $this->createEndpoint('test-discord-a');
        $endpointB = $this->createEndpoint('test-discord-b');

        $message = $this->createMessage();

        $this->createDeliveryTask($message, $endpointA, 1);
        $this->createDeliveryTask($message, $endpointB, 1);

        $job = new ProcessMessageJob($message->id);
        $job->handle();

        Queue::assertPushed(ProcessEndpointJob::class, 2);

        Queue::assertPushed(
            ProcessEndpointJob::class,
            fn (ProcessEndpointJob $job): bool =>
                $job->messageId === $message->id
                && $job->deliveryEndpointId === $endpointA->id,
        );

        Queue::assertPushed(
            ProcessEndpointJob::class,
            fn (ProcessEndpointJob $job): bool =>
                $job->messageId === $message->id
                && $job->deliveryEndpointId === $endpointB->id,
        );
    }

    /**
     * 同一端點有多個分段任務時，只應派送一個 Job。
     */
    public function test_message_job_dispatches_only_one_job_for_duplicate_endpoint_tasks(): void
    {
        Queue::fake();

        $endpoint = $this->createEndpoint('test-discord');

        $message = $this->createMessage();

        $this->createDeliveryTask($message, $endpoint, 1);
        $this->createDeliveryTask($message, $endpoint, 2);

        $job = new ProcessMessageJob($message->id);
        $job->handle();

        Queue::assertPushed(ProcessEndpointJob::class, 1);

        Queue::assertPushed(
            ProcessEndpointJob::class,
            fn (ProcessEndpointJob $job): bool =>
                $job->messageId === $message->id
                && $job->deliveryEndpointId === $endpoint->id,
        );
    }

    /**
     * 訊息已不存在時，不應派送任何 Job。
     */
    public function test_message_job_does_not_dispatch_when_message_does_not_exist(): void
    {
        Queue::fake();

        $job = new ProcessMessageJob(999999);
        $job->handle();

        Queue::assertNothingPushed();
    }

    /**
     * 建立測試用來源系統。
     */
    private function createSystem(): System
    {
        return System::create([
            'code' => 'test-system',
            'name' => 'Test System',
            'environment' => SystemEnvironment::Development,
            'is_enabled' => true,
        ]);
    }

    /**
     * 建立測試用派送群組。
     */
    private function createDeliveryGroup(): DeliveryGroup
    {
        return DeliveryGroup::create([
            'code' => 'test-group',
            'name' => 'Test Group',
            'default_retention_days' => 365,
            'enabled' => true,
        ]);
    }

    /**
     * 建立測試用派送端點。
     */
    private function createEndpoint(string $code): DeliveryEndpoint
    {
        return DeliveryEndpoint::create([
            'provider' => 'discord',
            'environment' => SystemEnvironment::Development,
            'code' => $code,
            'name' => $code,
            'credentials_encrypted' => Crypt::encryptString(
                json_encode([
                    'bot_token' => 'test-bot-token',
                    'channel_id' => 'test-channel-id',
                ], JSON_THROW_ON_ERROR),
            ),
            'queue_name' => $code,
            'rate_limit_count' => 1,
            'rate_limit_seconds' => 1,
            'max_content_length' => 1000,
            'enabled' => true,
        ]);
    }

    /**
     * 建立測試用訊息。
     */
    private function createMessage(): Message
    {
        $system = $this->createSystem();
        $deliveryGroup = $this->createDeliveryGroup();

        $message = new Message([
            'system_id' => $system->id,
            'delivery_group_id' => $deliveryGroup->id,
            'requested_delivery_group_uuid' => $deliveryGroup->uuid,
            'environment' => $system->environment,
            'message_type' => 'user',
            'priority' => 'normal',
            'content' => 'Test message',
        ]);

        $message->status = MessageStatus::Pending;
        $message->retention_days = $deliveryGroup->default_retention_days;
        $message->delete_at = now()->addDays($message->retention_days);
        $message->save();

        return $message;
    }

    /**
     * 建立測試用派送任務。
     */
    private function createDeliveryTask(
        Message $message,
        DeliveryEndpoint $endpoint,
        int $sequence,
    ): DeliveryTask {
        $task = $message->deliveryTasks()->make([
            'delivery_endpoint_id' => $endpoint->id,
            'sequence' => $sequence,
            'total_parts' => 2,
            'content' => "Test message part {$sequence}",
            'priority' => 'normal',
        ]);

        $task->status = DeliveryTaskStatus::Pending;
        $task->save();

        return $task;
    }
}
