<?php

namespace Laraverse\LaravelAuth\Http\Traits;

use Illuminate\Http\JsonResponse;
use stdClass;

trait ApiResponse
{

    static $codes = array(
        100 => 'Continue',
        101 => 'Switching Protocols',
        200 => 'OK',
        201 => 'Created',
        202 => 'Accepted',
        203 => 'Non-Authoritative Information',
        204 => 'No Content',
        205 => 'Reset Content',
        206 => 'Partial Content',
        300 => 'Multiple Choices',
        301 => 'Moved Permanently',
        302 => 'Found',
        303 => 'See Other',
        304 => 'Not Modified',
        305 => 'Use Proxy',
        306 => '(Unused)',
        307 => 'Temporary Redirect',
        400 => 'Bad Request',
        401 => 'Unauthorized',
        402 => 'Payment Required',
        403 => 'Forbidden',
        404 => 'Not Found',
        405 => 'Method Not Allowed',
        406 => 'Not Acceptable',
        407 => 'Proxy Authentication Required',
        408 => 'Request Timeout',
        409 => 'Conflict',
        410 => 'Gone',
        411 => 'Length Required',
        412 => 'Precondition Failed',
        413 => 'Request Entity Too Large',
        414 => 'Request-URI Too Long',
        415 => 'Unsupported Media Type',
        416 => 'Requested Range Not Satisfiable',
        417 => 'Expectation Failed',
        422 => 'Unprocessable Content',
        500 => 'Internal Server Error',
        501 => 'Not Implemented',
        502 => 'Bad Gateway',
        503 => 'Service Unavailable',
        504 => 'Gateway Timeout',
        505 => 'HTTP Version Not Supported'
    );

    public function errorResponse($statusCode = 400, $message = null, $errors = null): JsonResponse
    {
        $data = [
            'success' => false,
            'message' => $message ?? "Given data is invalid",
            'errors' => $errors ?? new stdClass,
        ];

        return response()->json($data, $statusCode);
    }

    public function successResponse($statusCode = 200, $message = 'Data', $data = null, array $meta = []): JsonResponse
    {
        $payload = [
            'success' => true,
            'message' => $message,
            'data' => $data ?? new stdClass,
        ];

        if (! empty($meta)) {
            $payload = array_merge($payload, $meta);
        }

        return response()->json($payload, $statusCode);
    }

    public function paginatedSuccessResponse(
        $statusCode = 200,
        $message = 'Data fetched successfully',
        $data = null,
        $customPagination = []
    ): JsonResponse {

        if (empty($customPagination)) {
            
            $customPagination['total_records'] = $data->total();
            
            $customPagination['current_page'] = $data->currentPage();
            
            $customPagination['last_page'] = $data->lastPage();
            
            $customPagination['per_page_records'] = $data->perPage();
        
        }

        $paginationData = [
            'success' => true,
            'message' => $message,
            'data' => $data ?? new stdClass,
            'pagination' => $customPagination
        ];

        return response()->json($paginationData, $statusCode);
    }

    public function paginatedSuccessResponseWithMeta(
        $statusCode = 200,
        $message = 'Data fetched successfully',
        $data = null,
        $customPagination = [],
        $meta = []
    ): JsonResponse {
        if (empty($customPagination)) {
            $customPagination['total_records'] = $data->total();
            $customPagination['current_page'] = $data->currentPage();
            $customPagination['last_page'] = $data->lastPage();
            $customPagination['per_page_records'] = $data->perPage();
        }

        $payload = [
            'success' => true,
            'message' => $message,
            'data' => $data ?? new stdClass,
            'pagination' => $customPagination,
        ];

        if (! empty($meta)) {
            $payload = array_merge($payload, $meta);
        }

        return response()->json($payload, $statusCode);
    }
}
