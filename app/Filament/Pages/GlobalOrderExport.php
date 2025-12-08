<?php

namespace App\Filament\Pages;

use App\Models\Order;
use App\Models\Tenant;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Response;
use Stancl\Tenancy\Facades\Tenancy;
use Symfony\Component\HttpFoundation\StreamedResponse;

class GlobalOrderExport extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-arrow-down-tray';

    protected static ?string $navigationLabel = 'Global Fulfillment';

    protected static ?string $title = 'Global Order Export';

    protected static string $view = 'filament.pages.global-order-export';

    protected function getHeaderActions(): array
    {
        return [
            Action::make('download_csv')
                ->label('Download Fulfillment CSV')
                ->icon('heroicon-o-arrow-down-tray')
                ->action(function () {
                    return $this->downloadCsv();
                }),
        ];
    }

    public function downloadCsv(): StreamedResponse
    {
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="fulfillment-export-'.now()->format('Y-m-d-H-i').'.csv"',
        ];

        return Response::stream(function () {
            $handle = fopen('php://output', 'w');

            // Add BOM for Excel compatibility
            fwrite($handle, "\xEF\xBB\xBF");

            // Header Row
            fputcsv($handle, [
                'Brand (Tenant)',
                'Order ID',
                'Order Number',
                'Date',
                'Customer Name',
                'Shipping Address',
                'Shipping City',
                'Shipping State',
                'Shipping Zip',
                'Item Name',
                'Item SKU',
                'Quantity',
                'Variant Info',
            ]);

            $tenants = Tenant::all();

            foreach ($tenants as $tenant) {
                try {
                    Tenancy::initialize($tenant);

                    // Fetch pending orders
                    $orders = Order::where('status', 'pending')
                        ->with(['items', 'user'])
                        ->get();

                    foreach ($orders as $order) {
                        foreach ($order->items as $item) {
                            fputcsv($handle, [
                                $tenant->id, // Brand
                                $order->id,
                                $order->order_number,
                                $order->created_at->format('Y-m-d H:i'),
                                $order->shipping_first_name.' '.$order->shipping_last_name,
                                $order->shipping_address_1.($order->shipping_address_2 ? ' '.$order->shipping_address_2 : ''),
                                $order->shipping_city,
                                $order->shipping_state,
                                $order->shipping_postcode,
                                $item->product_name,
                                $item->product_sku,
                                $item->quantity,
                                json_encode($item->meta_data ?? []),
                            ]);
                        }
                    }

                    Tenancy::end();
                } catch (\Exception $e) {
                    // Log error but continue to next tenant
                    \Log::error("Export failed for tenant {$tenant->id}: ".$e->getMessage());
                    if (Tenancy::getTenant() !== null) {
                        Tenancy::end();
                    }
                }
            }

            fclose($handle);
        }, 200, $headers);
    }
}
