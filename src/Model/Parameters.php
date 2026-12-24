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

namespace F0ska\AutoGridBundle\Model;

use F0ska\AutoGridBundle\Definition\EntityDefinition;
use F0ska\AutoGridBundle\Definition\FieldKind;
use F0ska\AutoGridBundle\Service\RowActionPermissionService;
use F0ska\AutoGridBundle\Service\ParametersService;
use F0ska\AutoGridBundle\ValueObject\AutoGridMode;
use InvalidArgumentException;

class Parameters
{
    private ParametersService $parametersService;
    private RowActionPermissionService $rowActionPermissionService;

    public string $action = '';
    public array $route;
    public string $agId;
    public array $permissions = [];
    public array $request = [];
    /** Entity-level options; a field option is changed through $fields. */
    public EntityDefinition $definition;
    public string $containerId = '';
    public string $containerClass = '';
    /** @var array<string, bool> Visible parts of the page around the grid. */
    public array $chrome = [];
    /** @var FieldParameter[] */
    public array $fields = [];
    public array $query = [];
    public ?string $message = null;
    public ViewParameter $view;
    public array $customization = [];
    public AutoGridMode $mode = AutoGridMode::Default;

    public function __construct(
        array $initial,
        ParametersService $parametersService,
        RowActionPermissionService $rowActionPermissionService
    ) {
        foreach ($initial as $key => $value) {
            if (!property_exists($this, $key)) {
                throw new InvalidArgumentException(
                    sprintf('Property "%s" does not exist in class "%s".', $key, self::class)
                );
            }
            $this->{$key} = $value;
        }
        $this->view = new ViewParameter();
        $this->parametersService = $parametersService;
        $this->rowActionPermissionService = $rowActionPermissionService;
    }

    public function isGranted(string $action, ?object $entity = null): bool
    {
        if (empty($this->permissions[$action])) {
            return false;
        }

        return $entity === null || $this->rowActionPermissionService->isGranted($action, $entity, $this);
    }

    public function isRowActionGranted(string $action, ?object $entity = null): bool
    {
        if (array_key_exists($action, $this->permissions) && empty($this->permissions[$action])) {
            return false;
        }

        return $entity === null || $this->rowActionPermissionService->isGranted($action, $entity, $this);
    }

    public function isAnyGranted(): bool
    {
        return !empty(array_filter($this->permissions));
    }

    public function isFieldGranted(FieldParameter $field, string $action): bool
    {
        return !empty($field->permissions[$action]);
    }

    public function actionUrl(string $action, array $params = []): string
    {
        return $this->parametersService->getActionUrl($action, $params, $this);
    }

    /**
     * @return array<string, FieldParameter> Fields that a DQL subquery provides, by name.
     */
    public function getDqlFields(): array
    {
        return array_filter(
            $this->fields,
            static fn(FieldParameter $field): bool => $field->definition->kind === FieldKind::Virtual
                && $field->definition->dql !== null
        );
    }

    /**
     * Applies replaced or added field definitions to the entity definition, which checks them together.
     */
    public function synchronizeDefinition(): bool
    {
        $isChanged = false;
        foreach ($this->fields as $name => $field) {
            if (($this->definition->fields[$name] ?? null) !== $field->definition) {
                $this->definition = $this->definition->withField($field->definition);
                $isChanged = true;
            }
        }

        return $isChanged;
    }

    public function initPagination(int $totalResults): void
    {
        $limit = $this->view->pagination['limit'];
        $page = $this->view->pagination['page'];
        if ($totalResults && (int) ceil($totalResults / $limit) < $page) {
            unset($this->request['page']);
            $this->view->pagination['page'] = 1;
        }
        $this->view->pagination['count'] = $totalResults;
    }

    public function getActionTemplate(string $code): string
    {
        return $this->definition->templates['action.' . $code] ?? $this->parametersService->getTemplate(
            'action.' . $code
        );
    }

    public function render(array $parameters = []): array
    {
        $parameters['action'] = $this->action;
        $parameters['route'] = $this->route;
        $parameters['agId'] = $this->agId;
        $parameters['permissions'] = $this->permissions;
        $parameters['request'] = $this->request;
        $parameters['definition'] = $this->definition;
        $parameters['containerId'] = $this->containerId;
        $parameters['containerClass'] = $this->containerClass;
        $parameters['chrome'] = $this->chrome;
        $parameters['fields'] = $this->fields;
        $parameters['query'] = $this->query;
        $parameters['view'] = $this->view;
        $parameters['message'] = $parameters['message'] ?? $this->message;
        $parameters['customization'] = $this->customization;

        $parameters['agIsGranted'] = fn(string $action, ?object $entity = null) => $this->isGranted($action, $entity);
        $parameters['agIsRowActionGranted'] = fn(string $action, ?object $entity = null) => $this->isRowActionGranted(
            $action,
            $entity
        );
        $parameters['agIsAnyGranted'] = fn() => $this->isAnyGranted();
        $parameters['agActionUrl'] = fn(string $action, array $params = []) => $this->actionUrl($action, $params);

        return $parameters;
    }
}
