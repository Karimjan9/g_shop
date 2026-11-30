<?php

namespace App\Livewire\Admin;

use App\Models\Customer;
use App\Models\CustomOrder;
use App\Models\Feedback;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class DashboardOverview extends Component
{
    public function render(): View
    {
        $monthlyOrderValue = Order::query()
            ->whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->where('status', '!=', Order::STATUS_CANCELLED)
            ->sum('total_amount');

        $statusCounts = Order::query()->selectRaw('status, COUNT(*) AS aggregate')->groupBy('status')->pluck('aggregate', 'status');
        $customStatusCounts = CustomOrder::query()->selectRaw('status, COUNT(*) AS aggregate')->groupBy('status')->pluck('aggregate', 'status');
        $totalOrders = $statusCounts->sum();

        return view('livewire.admin.dashboard-overview', [
            'newOrdersCount' => (int) $statusCounts->get(Order::STATUS_NEW, 0),
            'newCustomOrdersCount' => (int) $customStatusCounts->get(CustomOrder::STATUS_NEW, 0),
            'reviewingCustomOrdersCount' => (int) $customStatusCounts->get(CustomOrder::STATUS_REVIEWING, 0),
            'pendingFeedbackCount' => Feedback::query()->where('is_approved', false)->count(),
            'statCards' => [
                [
                    'label' => 'Oylik buyurtmalar qiymati',
                    'value' => number_format((float) $monthlyOrderValue, 0, '.', ' ').' so‘m',
                    'hint' => 'Bekor qilinganlar kirmaydi; bu to‘langan tushum emas.',
                ],
                [
                    'label' => 'Bugungi buyurtmalar',
                    'value' => Order::query()->whereDate('created_at', today())->count().' ta',
                    'hint' => 'Bugun kelib tushgan barcha buyurtmalar.',
                ],
                [
                    'label' => 'Mijozlar bazasi',
                    'value' => Customer::query()->count().' ta',
                    'hint' => 'Bazaga saqlangan mijozlar.',
                ],
                [
                    'label' => 'Faol katalog',
                    'value' => Product::query()->where('is_active', true)->count().' ta',
                    'hint' => 'Faol deb belgilangan mahsulotlar.',
                ],
            ],
            'orderStatuses' => collect(Order::statusOptions())->map(fn (string $label, string $status): array => [
                'label' => $label,
                'status' => $status,
                'count' => (int) $statusCounts->get($status, 0),
                'percentage' => $totalOrders > 0 ? round($statusCounts->get($status, 0) * 100 / $totalOrders, 1) : 0,
            ])->values(),
            'recentOrders' => Order::query()->latest()->take(6)
                ->get(['id', 'order_number', 'customer_name', 'phone', 'status', 'total_amount', 'created_at']),
            'selectedProducts' => Product::query()->where('is_active', true)->where('is_featured', true)
                ->latest('updated_at')->take(4)->get(['id', 'name', 'sku', 'price', 'main_image']),
            'customOrders' => CustomOrder::query()->whereIn('status', [CustomOrder::STATUS_NEW, CustomOrder::STATUS_REVIEWING])
                ->oldest()->take(4)->get(['id', 'order_number', 'customer_name', 'status', 'inquiry_type', 'created_at']),
        ]);
    }
}
