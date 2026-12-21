<?php

namespace App\Form;

use App\Entity\Beneficiary;
use App\Entity\Task;
use Doctrine\Common\Collections\ArrayCollection;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use App\Entity\Commission;

class TaskType extends AbstractType
{
    private $tokenStorage;

    public function __construct(TokenStorageInterface $tokenStorage)
    {
        $this->tokenStorage = $tokenStorage;
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        // an anonymous visitor has no token since Symfony 6: no user
        $user = $this->tokenStorage->getToken()?->getUser();

        $builder->addEventListener(FormEvents::PRE_SET_DATA, function (FormEvent $event) use ($user): void {
            $form = $event->getForm();
            $taskData = $event->getData();

            if ($user->hasRole('ROLE_ADMIN') || $user->hasRole('ROLE_SUPER_ADMIN')) {
                $form->add('commissions', EntityType::class, [
                    'class' => Commission::class,
                    'choice_label'     => 'name',
                    'multiple'     => true,
                    'required' => true,
                    'label' => 'Commission(s)',
                ]);
            } else {
                $form->add('commissions', EntityType::class, [
                    'class' => Commission::class,
                    'choices' => $user->getBeneficiary()->getCommissions(),
                    'choice_label'     => 'name',
                    'multiple'     => true,
                    'required' => true,
                    'label' => 'Commission(s) / College(s)',
                ]);
            }

            $form->add('title', TextType::class, ['label' => 'titre'])
                ->add('due_date', TextType::class, ['required' => true, 'attr' => ['class' => 'datepicker'], 'label' => 'Echéance'])
                ->add('priority', ChoiceType::class, [
                    'label' => 'priorité',
                    'choices' => [
                        'Non definie' => 0,
                        Task::PRIORITY_ANNEXE_VALUE . ' ANNEXE' => Task::PRIORITY_ANNEXE_VALUE,
                        Task::PRIORITY_NORMAL_VALUE . ' NORMAL' => Task::PRIORITY_NORMAL_VALUE,
                        Task::PRIORITY_IMPORTANT_VALUE . ' IMPORTANT' => Task::PRIORITY_IMPORTANT_VALUE,
                        Task::PRIORITY_URGENT_VALUE . ' URGENT' => Task::PRIORITY_URGENT_VALUE,
                    ],
                ])
            ;

            if ($taskData && $taskData->getId()) {
                $form->add('created_at', TextType::class, [
                    'required' => true,
                    'label' => 'Début',
                    'attr' => ['class' => 'datepicker'],
                ]);
                $form->add('closed', CheckboxType::class, [
                    'required' => false,
                    'label' => 'Terminée',
                    'attr' => ['class' => 'filled-in'],
                ]);
                $form->add('status', TextType::class, ['required' => false, 'label' => 'Status']);
                if ($taskData->getCommissions()->count() > 0) {
                    $collection = [];
                    foreach ($taskData->getCommissions() as $commission) {
                        $collection = array_merge($commission->getBeneficiaries()->toArray(), $collection);
                    }
                    $beneficiaries = new ArrayCollection($collection);
                    $form->add('owners', EntityType::class, [
                        'class' => Beneficiary::class,
                        'label' => 'Personne(s) ressource(s)',
                        'choice_label'     => 'display_name',
                        'choices' => $beneficiaries,
                        'multiple'     => true,
                        'required' => false,
                    ]);
                }
            }

        });


    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Task::class,
        ]);
    }

    public function getBlockPrefix(): string
    {
        return 'App_task';
    }
}
