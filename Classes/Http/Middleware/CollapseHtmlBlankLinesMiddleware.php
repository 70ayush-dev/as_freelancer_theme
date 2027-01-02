<?php

declare(strict_types=1);

namespace AS\AsFreelancerTheme\Http\Middleware;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use TYPO3\CMS\Core\Http\Stream;

/**
 * Collapses long runs of blank source lines in HTML documents (Fluid spaceless cannot strip CE boundaries).
 */
final class CollapseHtmlBlankLinesMiddleware implements MiddlewareInterface
{
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $response = $handler->handle($request);
        $type = $response->getHeaderLine('Content-Type');
        if ($type !== '' && !str_contains($type, 'text/html')) {
            return $response;
        }
        $body = (string)$response->getBody();
        if ($body === '') {
            return $response;
        }
        $collapsed = preg_replace("/\n{3,}/", "\n\n", $body) ?? $body;
        if ($collapsed === $body) {
            return $response;
        }
        $stream = new Stream('php://temp', 'rw+');
        $stream->write($collapsed);
        return $response->withBody($stream);
    }
}