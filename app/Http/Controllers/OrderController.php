<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Order;

class OrderController extends Controller
{
    function store(Request $request)
    {
        $secretKey = env('FLIP_SECRET_KEY');
        $authHeader = 'Basic ' . base64_encode($secretKey . ':');

        $payload = json_encode([
            "title"                    => $request->title,
            "type"                     => "SINGLE",
            "amount"                   => $request->amount,
            "expired_date"             => "2026-12-20 13:00",
            "redirect_url"             => "https://google.com",
            "reference_id"             => "MerchantRefID732498",
            "is_address_required"      => false,
            "is_phone_number_required" => false,
        ]);

        $curl = curl_init();

        curl_setopt_array($curl, array(
            CURLOPT_URL            => 'https://bigflip.id/big_sandbox_api/v2/pwf/bill',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING       => '',
            CURLOPT_MAXREDIRS      => 10,
            CURLOPT_TIMEOUT        => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION   => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST  => 'POST',
            CURLOPT_POSTFIELDS     => $payload,
            CURLOPT_HTTPHEADER     => array(
                'Content-Type: application/json',
                'Accept: application/json',
                'Authorization: ' . $authHeader,
            ),
        ));

        $response = curl_exec($curl);
        curl_close($curl);

        $dataResponse = json_decode($response);

        if (!$dataResponse || !isset($dataResponse->link_id)) {
            return response()->json([
                'message'  => 'Gagal membuat payment link dari Flip',
                'response' => $response
            ], 500);
        }

        $order = new Order();
        $order->title       = $request->title;
        $order->amount      = $request->amount;
        $order->status      = 'pending';
        $order->external_id = $dataResponse->link_id;
        $order->url         = $dataResponse->link_url;
        $order->save();

        return response()->json($order);
    }
}