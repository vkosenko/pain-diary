<?php

declare(strict_types=1);

namespace App\Form;

use App\Form\Model\PainEntryInput;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CollectionType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/** @extends AbstractType<PainEntryInput> */
final class PainEntryType extends AbstractType
{
    public function __construct(
        #[Autowire('%app.timezone%')]
        private readonly string $timezone,
    ) {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('occurredAt', DateTimeType::class, [
                'label' => 'When?',
                'widget' => 'single_text',
                'input' => 'datetime_immutable',
                'model_timezone' => 'UTC',
                'view_timezone' => $this->timezone,
            ])
            ->add('pains', CollectionType::class, [
                'entry_type' => PainType::class,
                'label' => false,
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => PainEntryInput::class,
        ]);
    }
}