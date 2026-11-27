<?php

declare(strict_types=1);

namespace App\Form;

use App\Entity\Pain;
use App\Form\Model\PainInput;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/** @extends AbstractType<PainInput> */
final class PainType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('selected', CheckboxType::class, [
                'required' => false,
            ])
            ->add('intensity', IntegerType::class, [
                'label' => 'Intensity',
                'attr' => [
                    'min' => Pain::MIN_INTENSITY,
                    'max' => Pain::MAX_INTENSITY,
                    'step' => 1,
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => PainInput::class,
        ]);
    }
}