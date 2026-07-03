<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CampaignRequest;
use App\Http\Resources\CampaignDetailResource;
use App\Http\Resources\CampaignRecipientResource;
use App\Http\Resources\CampaignResource;
use App\Jobs\Campaign\DispatchCampaignJob;
use App\Models\Campaign;
use App\Models\CampaignRecipient;
use App\Models\Customer;
use App\Services\Campaign\CampaignDispatcher;
use App\Services\Campaign\CampaignProgressService;
use Illuminate\Http\Request;

class CampaignController extends Controller
{
    public function __construct(
        private CampaignDispatcher $dispatcher,
        private CampaignProgressService $progressService,
    ) {}

    public function index(Request $request)
    {
        $perPage = $request->integer('per_page', 10);

        $campaigns = Campaign::query()
            ->when($request->filled('keyword'), fn ($q) =>
                $q->where('name', 'like', '%' . $request->keyword . '%')
            )
            ->when($request->filled('status'), fn ($q) =>
                $q->where('status', $request->status)
            )
            ->latest()
            ->paginate($perPage);

        return response()->json([
            'success'    => true,
            'message'    => 'Lấy danh sách chiến dịch thành công.',
            'data'       => CampaignResource::collection($campaigns->items()),
            'pagination' => [
                'current_page' => $campaigns->currentPage(),
                'per_page'     => $campaigns->perPage(),
                'total'        => $campaigns->total(),
                'last_page'    => $campaigns->lastPage(),
            ],
        ]);
    }

    public function show($id)
    {
        $campaign = Campaign::find($id);

        if (! $campaign) {
            return response()->json([
                'success' => false,
                'message' => 'Chiến dịch không tồn tại.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Lấy chi tiết chiến dịch thành công.',
            'data'    => new CampaignDetailResource($campaign),
        ]);
    }

    public function store(CampaignRequest $request)
    {
        $campaign = Campaign::create([
            'name'             => $request->name,
            'subject'          => $request->subject,
            'content'          => $request->content,
            'channel'          => $request->channel,
            'target_type'      => $request->target_type ?? 'all',
            'max_retries'      => $request->max_retries,
            'status'           => 'draft',
            'total_recipients' => $request->target_type === 'selected'
                ? count($request->customer_ids ?? [])
                : Customer::where('is_active', true)->count(),
            'success_count' => 0,
            'failed_count'  => 0,
            'pending_count' => 0,
        ]);

        if ($request->target_type === 'selected' && $request->filled('customer_ids')) {
            $campaign->customers()->sync($request->customer_ids);
        }

        return response()->json([
            'success' => true,
            'message' => 'Tạo chiến dịch thành công.',
            'data'    => new CampaignResource($campaign),
        ]);
    }

    public function send(Campaign $campaign)
    {
        if ($campaign->status !== 'draft') {
            return response()->json([
                'success' => false,
                'message' => 'Chỉ có thể gửi chiến dịch ở trạng thái draft.',
            ], 422);
        }

        // Tạo hàng loạt CampaignRecipient (pending) bằng insert batch — không dùng create() từng dòng
        $total = $this->dispatcher->prepareRecipients($campaign);

        // Đưa vào queue — API trả về ngay, không chờ gửi xong
        DispatchCampaignJob::dispatch($campaign);

        return response()->json([
            'success' => true,
            'message' => 'Chiến dịch đã được đưa vào hàng đợi gửi.',
            'data'    => [
                'campaign_id'      => $campaign->id,
                'status'           => 'sending',
                'total_recipients' => $total,
            ],
        ]);
    }

    public function progress(Campaign $campaign)
    {
        return response()->json([
            'success' => true,
            'data'    => $this->progressService->getProgress($campaign),
        ]);
    }

    public function recipients(Request $request, $campaignId)
    {
        $perPage = $request->integer('per_page', 10);

        $query = CampaignRecipient::with('customer')
            ->where('campaign_id', $campaignId);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('keyword')) {
            $keyword = $request->keyword;
            $query->whereHas('customer', fn ($q) =>
                $q->where('name', 'like', "%{$keyword}%")
                  ->orWhere('email', 'like', "%{$keyword}%")
            );
        }

        $recipients = $query->paginate($perPage);

        return response()->json([
            'success'    => true,
            'message'    => 'Lấy danh sách người nhận thành công.',
            'data'       => CampaignRecipientResource::collection($recipients),
            'pagination' => [
                'current_page' => $recipients->currentPage(),
                'per_page'     => $recipients->perPage(),
                'total'        => $recipients->total(),
                'last_page'    => $recipients->lastPage(),
            ],
        ]);
    }
}
