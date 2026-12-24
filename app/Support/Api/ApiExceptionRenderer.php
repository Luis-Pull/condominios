<?php

namespace App\Support\Api;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Exceptions\BackedEnumCaseNotFoundException;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * Gives the exceptions of the `api/*` routes the envelope of ApiResponseTrait.
 *
 * Registered in bootstrap/app.php. The handler of Laravel has already turned its own exceptions,
 * like a model that is not found, into HTTP exceptions when it calls this class.
 */
final class ApiExceptionRenderer
{
    use ApiResponseTrait;

    /**
     * Null leaves the exception to the default rendering of Laravel.
     */
    public function render(Throwable $exception, Request $request): ?JsonResponse
    {
        // Not is('api/*'): it never matches a path that is not valid UTF-8, and those also end here.
        if (! str_starts_with($request->decodedPath(), 'api/')) {
            return null;
        }

        return match (true) {
            // These exceptions carry the response that the code chose.
            $exception instanceof HttpResponseException,
            $exception instanceof ValidationException && $exception->response !== null => null,
            $exception instanceof ValidationException                                  => $this->error(
                $exception->getMessage(),
                $exception->status,
                $exception->errors(),
            ),
            $exception instanceof AuthenticationException => $this->error(
                $exception->getMessage(),
                Response::HTTP_UNAUTHORIZED,
            ),
            $exception instanceof HttpExceptionInterface => $this->error(
                $this->httpMessage($exception),
                $exception->getStatusCode(),
            )->withHeaders($exception->getHeaders()),
            default => $this->error(
                config('app.debug') ? $exception->getMessage() : 'Server Error',
                Response::HTTP_INTERNAL_SERVER_ERROR,
            ),
        };
    }

    private function httpMessage(HttpExceptionInterface $exception): string
    {
        $previous = $exception->getPrevious();

        // The messages of these two name a PHP class of the application.
        $namesAClass = $previous instanceof ModelNotFoundException
            || $previous instanceof BackedEnumCaseNotFoundException;

        if ($exception->getMessage() !== '' && ! $namesAClass) {
            return $exception->getMessage();
        }

        return Response::$statusTexts[$exception->getStatusCode()] ?? 'Error';
    }
}
