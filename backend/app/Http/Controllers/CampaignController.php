<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Campaign;

class CampaignController extends Controller
{
    public function preview($id)
    {
        $email = Campaign::findOrFail($id); // Giả sử bạn lấy từ DB ra

        return response($email->content, 200)
                ->header('Content-Type', 'text/html; charset=utf-8');
    }
}
