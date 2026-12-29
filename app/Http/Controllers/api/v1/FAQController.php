<?php

namespace App\Http\Controllers\api\v1;

use App\Http\Controllers\Controller;
use App\Models\FAQ;
use Illuminate\Http\Request;

class FAQController extends BaseApiController
{
    public function showFAQ()
    {
        $faqs = FAQ::get();
        return $this->sendResponse($faqs,'faqs fetched successfully.');
        
    }
}
