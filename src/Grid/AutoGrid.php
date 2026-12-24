<?php
/*
 * This file is part of the F0ska/AutoGrid package.
 *
 * (c) Victor Shvets
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace F0ska\AutoGridBundle\Grid;

use F0ska\AutoGridBundle\Exception\RenderException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Result of a grid: a response that the controller must return, or a template to render.
 */
final class AutoGrid
{
    private ?Response $response = null;
    private ?string $template = null;

    /** @var array<string, mixed> */
    private array $context = [];

    public function __construct(private readonly string $id)
    {
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getResponse(): ?Response
    {
        return $this->response;
    }

    public function setResponse(?Response $response): void
    {
        $this->response = $response;
    }

    public function getTemplate(): string
    {
        return $this->template ?? throw new RenderException(
            sprintf('The grid "%s" has no template; if it has a response, return getResponse().', $this->id)
        );
    }

    public function setTemplate(string $template): void
    {
        $this->template = $template;
    }

    /**
     * @return array<string, mixed> Variables of the template.
     */
    public function getContext(): array
    {
        return $this->context;
    }

    /**
     * @param array<string, mixed> $context
     */
    public function setContext(array $context): void
    {
        $this->context = $context;
    }
}
