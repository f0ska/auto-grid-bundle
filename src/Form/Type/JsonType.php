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
use Symfony\Component\Form\Exception\TransformationFailedException;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\PropertyAccess\Exception\InvalidArgumentException;
use Symfony\Component\PropertyAccess\PropertyAccessorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Edits an array or an object as JSON text.
 *
 * @internal
 */
final class JsonType extends AbstractType
{
    public function __construct(
        private readonly PropertyAccessorInterface $propertyAccessor,
        private readonly TranslatorInterface $translator
    ) {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $asArray = !$options['as_object'];
        $builder->addModelTransformer(new CallbackTransformer(
            static fn(mixed $data): ?string => in_array($data, [null, []], true) ? null : json_encode(
                $data,
                JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            ),
            static function (?string $json) use ($asArray): mixed {
                if ($json === null) {
                    return null;
                }
                $data = json_decode($json, $asArray);
                if (json_last_error() !== JSON_ERROR_NONE) {
                    throw new TransformationFailedException(json_last_error_msg());
                }

                return $data;
            }
        ));
    }

    public function finishView(FormView $view, FormInterface $form, array $options): void
    {
        $view->vars['attr'] += ['rows' => 5];
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefault('as_object', false);
        $resolver->setAllowedTypes('as_object', 'bool');
        $resolver->setDefault('setter', $this->write(...));
    }

    /**
     * Writes the value into the record; valid JSON that the property cannot hold is an error of the field.
     */
    private function write(object|array &$record, mixed $value, FormInterface $form): void
    {
        try {
            $this->propertyAccessor->setValue($record, (string) $form->getPropertyPath(), $value);
        } catch (InvalidArgumentException) {
            $message = $form->getConfig()->getOption('invalid_message');
            $form->addError(new FormError($this->translator->trans($message, [], 'validators')));
        }
    }

    public function getParent(): string
    {
        return TextareaType::class;
    }

    public function getBlockPrefix(): string
    {
        return 'autogrid_json';
    }
}
