<?php

namespace Tests\Unit\Services;

use Tests\TestCase;
use Mockery;
use App\Models\User;
use App\Models\Product;
use App\Services\ScanService;
use App\Repositories\RewardCodeRepository;
use App\Repositories\ProductRepository;
use App\Repositories\ActionLogRepository;
use App\Services\ContextBuilderService;
use App\Events\FirstProductScanned;
use App\Events\StandardProductScanned;
use Illuminate\Support\Facades\Event;
use Illuminate\Validation\ValidationException;

class ScanServiceTest extends TestCase
{
    private $rewardCodeRepo;
    private $productRepo;
    private $logRepo;
    private $contextBuilder;
    private $scanService;
    private $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->rewardCodeRepo = Mockery::mock(RewardCodeRepository::class);
        $this->productRepo = Mockery::mock(ProductRepository::class);
        $this->logRepo = Mockery::mock(ActionLogRepository::class);
        $this->contextBuilder = Mockery::mock(ContextBuilderService::class);

        $this->scanService = new ScanService(
            $this->productRepo,
            $this->rewardCodeRepo,
            $this->logRepo,
            $this->contextBuilder
        );

        $this->user = User::factory()->create();
    }

    public function test_it_throws_validation_exception_for_invalid_code(): void
    {
        $this->rewardCodeRepo
            ->shouldReceive('findValidCode')
            ->once()
            ->andReturn(null);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('This code is invalid or has already been used.');

        $this->scanService->processScan($this->user, 'invalid_code');
    }

    public function test_it_marks_code_as_used_and_logs_action(): void
    {
        $code = 'valid_code';
        $productId = 123;
        
        // Mock the reward code data
        $rewardCodeData = (object)[
            'id' => 456,
            'product_id' => $productId,
            'sku' => 'test-sku'
        ];

        $this->rewardCodeRepo
            ->shouldReceive('findValidCode')
            ->once()
            ->andReturn($rewardCodeData);

        $this->productRepo
            ->shouldReceive('findIdBySku')
            ->once()
            ->andReturn(\App\Domain\ValueObjects\ProductId::fromInt($productId));

        $this->logRepo
            ->shouldReceive('countUserActions')
            ->once()
            ->with(Mockery::type(\App\Domain\ValueObjects\UserId::class), 'scan')
            ->andReturn(1); // First scan

        $this->rewardCodeRepo
            ->shouldReceive('markCodeAsUsed')
            ->once()
            ->with(456, Mockery::type(\App\Domain\ValueObjects\UserId::class));

        $this->logRepo
            ->shouldReceive('create')
            ->once()
            ->with(Mockery::on(function ($args) use ($productId) {
                return $args['user_id'] === $this->user->id
                    && $args['action_type'] === 'scan'
                    && $args['object_id'] === $productId
                    && $args['meta_data'] === null
                    && $args['result'] === true
                    && isset($args['created_at']);
            }));

        $product = Product::factory()->make();
        $this->productRepo
            ->shouldReceive('find')
            ->once()
            ->with(Mockery::type(\App\Domain\ValueObjects\ProductId::class))
            ->andReturn($product);

        $context = ['user_snapshot' => [], 'product_snapshot' => []];
        $this->contextBuilder
            ->shouldReceive('build_event_context')
            ->once()
            ->with(Mockery::type(\App\Domain\ValueObjects\UserId::class), $product)
            ->andReturn($context);

        $this->scanService->processScan($this->user, $code);
    }
}