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

namespace F0ska\AutoGridBundle\Service;

use F0ska\AutoGridBundle\Model\Parameters;
use F0ska\AutoGridBundle\ValueObject\AutoGridMode;

class ParametersService
{
    public function __construct(
        private readonly ConfigurationService $configuration,
        private readonly GridUrlGenerator $urlGenerator,
        private readonly FieldBuilder $fieldBuilder,
        private readonly PermissionService $permissionService,
        private readonly RowActionPermissionService $rowActionPermissionService
    ) {
    }

    public function createParametersModel(array $initialParameters): Parameters
    {
        $parameters = new Parameters($initialParameters, $this, $this->rowActionPermissionService);
        $parameters->containerClass = $this->configuration->getFriendlyId();
        $parameters->permissions = $this->permissionService->getEntityPermissions(
            $parameters->definition,
            $parameters->agId
        );
        $parameters->chrome = array_fill_keys(
            ['title', 'grid_create', 'form_header', 'view_header', 'scroll_top'],
            $parameters->mode !== AutoGridMode::Embedded
        );
        $this->fieldBuilder->build($parameters);

        return $parameters;
    }

    public function getTemplate(string $code): string
    {
        return $this->configuration->getTemplate($code);
    }

    public function getActionUrl(string $action, array $params, Parameters $parameters): string
    {
        return $this->urlGenerator->generate($action, $params, $parameters);
    }
}
