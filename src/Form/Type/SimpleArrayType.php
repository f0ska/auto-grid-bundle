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

namespace F0ska\AutoGridBundle\Form\Type;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\CallbackTransformer;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\PropertyAccess\Exception\InvalidArgumentException;
use Symfony\Component\PropertyAccess\PropertyAccessorInterface;

/**
 * Edits a list of texts, one per line.
 *
 * @internal
 */
final class SimpleArrayType extends AbstractType
{
    public function __construct(private readonly PropertyAccessorInterface $propertyAccessor)
    {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->addModelTransformer(new CallbackTransformer(
            static fn(?array $data): ?string => empty($data) ? null : implode("\n", $data),
            static function (?string $text): ?array {
                $lines = array_map(trim(...), explode("\n", (string) $text));

                return array_values(array_filter($lines)) ?: null;
            }
        ));
    }

    public function finishView(FormView $view, FormInterface $form, array $options): void
    {
        $view->vars['attr'] += ['rows' => 5];
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefault('setter', $this->write(...));
    }

    /**
     * Writes the list into the record; an empty one is null, or an empty array if the property does not accept null.
     */
    private function write(object|array &$record, ?array $value, FormInterface $form): void
    {
        $path = (string) $form->getPropertyPath();
        try {
            $this->propertyAccessor->setValue($record, $path, $value);
        } catch (InvalidArgumentException) {
            $this->propertyAccessor->setValue($record, $path, $value ?? []);
        }
    }

    public function getParent(): string
    {
        return TextareaType::class;
    }

    public function getBlockPrefix(): string
    {
        return 'autogrid_simple_array';
    }
}
