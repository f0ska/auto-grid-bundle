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

namespace F0ska\AutoGridBundle\Request;

use F0ska\AutoGridBundle\BundleConfiguration;
use F0ska\AutoGridBundle\Exception\InvalidGridParameterException;
use Symfony\Component\HttpFoundation\Request;

/**
 * Reads the grid request from the query of the page or from the attributes of its route.
 *
 * @internal
 */
final class RequestParser
{
    public function __construct(
        private readonly BundleConfiguration $configuration,
        private readonly PayloadEncoder $encoder
    ) {
    }

    /**
     * @return GridRequest|null Null if the request addresses no grid.
     *
     * @throws InvalidGridParameterException if the request is malformed
     */
    public function parse(Request $request): ?GridRequest
    {
        if ($this->configuration->isSingleParamRequest()) {
            $payload = $this->read($request, $this->configuration->getSingleParamRequestCode());
            if ($payload === null) {
                return null;
            }
            $data = is_string($payload) ? $this->encoder->decode($payload) : null;
        } else {
            $data = [
                $this->read($request, $this->configuration->getMultiParamRequestId()),
                $this->read($request, $this->configuration->getMultiParamRequestAction()),
                $request->query->all()[$this->configuration->getMultiParamRequestParams()] ?? [],
            ];
            if ($data[0] === null && $data[1] === null && empty($data[2])) {
                return null;
            }
        }

        if (
            !is_array($data)
            || !is_string($data[0] ?? null)
            || !is_string($data[1] ?? null)
            || !is_array($data[2] ?? null)
            || json_encode($data) === false // the text is not UTF-8
        ) {
            throw new InvalidGridParameterException('Bad request');
        }

        return new GridRequest($data[0], $data[1], $data[2], true);
    }

    /**
     * Reads a value of any type; an empty one counts as absent.
     */
    private function read(Request $request, string $name): mixed
    {
        // InputBag::get() answers an array with an exception.
        foreach ([$request->query->all()[$name] ?? null, $request->attributes->get($name)] as $value) {
            if (!empty($value) || $value === '0') {
                return $value;
            }
        }

        return null;
    }
}
