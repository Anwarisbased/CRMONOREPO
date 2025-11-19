<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\HistoryService;
use App\Data\HistoryItemData;
use Illuminate\Http\Request;

class HistoryController extends Controller
{
    private HistoryService $historyService;

    public function __construct(HistoryService $historyService)
    {
        $this->historyService = $historyService;
    }

    /**
     * Get the user's points history
     */
    public function __invoke(Request $request)
    {
        $historyPaginator = $this->historyService->getPointsHistory($request->user());
        
        // Transform the paginator data to HistoryItemData objects
        $items = $historyPaginator->getCollection()->map(function ($item) {
            return HistoryItemData::from([
                'id' => $item['id'],
                'date' => is_string($item['date']) ? $item['date'] : $item['date']->toISOString(),
                'actionType' => $item['action_type'],
                'description' => $item['description'],
                'pointsChange' => $item['points_change']
            ]);
        });
        
        // Replace the collection with the transformed one
        $historyPaginator->setCollection($items);
        
        // Return the paginator with transformed data
        return $historyPaginator;
    }
}