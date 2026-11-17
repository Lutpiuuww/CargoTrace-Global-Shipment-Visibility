<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\AssistantUnavailable;
use App\Http\Controllers\Controller;
use App\Services\AssistantContextService;
use App\Services\GroqAssistantService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AssistantController extends Controller
{
    public function chat(Request $request, AssistantContextService $context, GroqAssistantService $assistant): JsonResponse
    {
        $input = $request->validate([
            'message' => ['required', 'string', 'max:1600', 'regex:/\S/u'],
            'language' => ['sometimes', Rule::in(['en','id','ms','es','fr','de','pt','ar','zh','ja'])],
            'shipment_id' => ['nullable', 'integer', 'min:1'],
            'history' => ['sometimes', 'array', 'max:6'],
            'history.*' => ['array:role,content'],
            'history.*.role' => ['required', Rule::in(['user','assistant'])],
            'history.*.content' => ['required', 'string', 'max:2000'],
        ]);
        $bundle = $context->build($request->user(), $input);
        try {
            $answer = $assistant->answer($input, $bundle['context']);
        } catch (AssistantUnavailable $exception) {
            return response()->json(['message'=>'The assistant is temporarily unavailable. Please try again shortly.', 'code'=>$exception->reason], $exception->status,
                ['Retry-After'=>(string) $exception->retryAfter, 'Cache-Control'=>'private, no-store']);
        }
        return response()->json(['data'=>[
            'answer'=>$answer, 'sources'=>$bundle['sources'],
            'kind'=>($bundle['sources'] || $bundle['context']['status_counts_in_scope']) ? 'shipment' : 'guide',
            'retrieved_at'=>$bundle['context']['retrieved_at_utc'],
        ]], 200, ['Cache-Control'=>'private, no-store']);
    }
}
