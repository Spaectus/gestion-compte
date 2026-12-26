<?php

namespace App\Form;

use App\Entity\Registration;
use Doctrine\ORM\EntityRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Validator\Constraints\Callback;
use Symfony\Component\Validator\Constraints\GreaterThan;
use Symfony\Component\Validator\Context\ExecutionContextInterface;
use App\Entity\User;

class RegistrationType extends AbstractType
{
    private $local_currency_name;
    private $tokenStorage;

    public function __construct(string $local_currency_name, TokenStorageInterface $tokenStorage)
    {
        $this->local_currency_name = $local_currency_name;
        $this->tokenStorage = $tokenStorage;
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        // an anonymous visitor has no token since Symfony 6: no user
        $user = $this->tokenStorage->getToken()?->getUser();

        $builder->addEventListener(FormEvents::PRE_SET_DATA, function (FormEvent $event) use ($user): void {
            // ... adding the name field if needed
            $form = $event->getForm();
            $registration = $event->getData();

            $form->add('date', DateType::class, [
                'label' => 'Date',
                'disabled' => !is_object($user) || (!($user->hasRole('ROLE_ADMIN') || $user->hasRole('ROLE_SUPER_ADMIN'))),
                'html5' => false,
                'widget' => 'single_text',
                'attr' => [
                    'class' => 'datepicker',
                ],
            ]);

            if (!is_object($user) || !$user->hasRole('ROLE_SUPER_ADMIN')) {
                if ($registration) {
                    if (!$registration->getAmount()) {
                        $form->add('amount', TextType::class, ['label' => 'Montant', 'attr' => ['placeholder' => '15'],
                            // The amount is free text ("5,5", "15 €"): what counts is the number it starts
                            // with, as before. GreaterThan(0) refuses such a text since Symfony 6.
                            'constraints' => [new Callback(static function ($amount, ExecutionContextInterface $context): void {
                                if (null !== $amount && !(floatval($amount) > 0)) {
                                    $context->buildViolation((new GreaterThan(0))->message)
                                        ->setParameter('{{ compared_value }}', '0')
                                        ->addViolation()
                                    ;
                                }
                            })]]);
                    } else {
                        $form->add('amount', TextType::class, ['label' => 'Montant', 'attr' => ['disabled' => 'true']]);
                    }
                    $form->add('registrar', EntityType::class, [
                        'label' => 'Enregistrée par',
                        'class' => User::class,
                        'query_builder' => function (EntityRepository $er) {
                            return $er->createQueryBuilder('u')
                                ->leftJoin('u.beneficiary', 'b')
                                ->addSelect('b')
                                ->orderBy('u.username', 'ASC')
                            ;
                        },
                        'choice_label' => 'username',
                        'attr' => [
                            'disabled' => !is_null($registration->getRegistrar()),
                        ],
                    ]);
                    $form->add('mode', ChoiceType::class, [
                        'choices' => [
                            'Espèce' => Registration::TYPE_CASH,
                            'Chèque' => Registration::TYPE_CHECK,
                            $this->local_currency_name => Registration::TYPE_LOCAL,
                            'HelloAsso' => Registration::TYPE_HELLOASSO,
                        ],
                        'label' => 'Mode de réglement',
                        'attr' => [
                            'disabled' => !is_null($registration->getMode()),
                        ],
                    ]); // todo, make it dynamic
                }
            } else {
                $form->add('amount', TextType::class, ['label' => 'Montant', 'attr' => ['placeholder' => '15']]);
                $form->add('registrar', EntityType::class, [
                    'label' => 'Enregistrée par',
                    'class' => User::class,
                    'query_builder' => function (EntityRepository $er) {
                        return $er->createQueryBuilder('u')
                            ->leftJoin('u.beneficiary', 'b')
                            ->addSelect('b')
                            ->orderBy('u.username', 'ASC')
                        ;
                    },
                    'choice_label' => 'username',
                ]);
                $form->add('mode', ChoiceType::class, ['choices'  => [
                    'Espèce' => Registration::TYPE_CASH,
                    'Chèque' => Registration::TYPE_CHECK,
                    $this->local_currency_name => Registration::TYPE_LOCAL,
                    // 'CB' => Registration::TYPE_CREDIT_CARD,
                ], 'label' => 'Mode de réglement']); // todo, make it dynamic
            }

        });

    }
}
