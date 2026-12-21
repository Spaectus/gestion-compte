<?php

namespace App\Form;

use App\Entity\Membership;
use App\Entity\Registration;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class MemberType extends AbstractType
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
            $memberData = $event->getData();

            if (is_object($user) && ($user->hasRole('ROLE_ADMIN') || $user->hasRole('ROLE_SUPER_ADMIN'))) {
                $form->add('member_number', IntegerType::class, ['label' => 'Numéro d\'adhérent']);
            } else {
                $form->add('member_number', IntegerType::class, ['label' => 'Numéro d\'adhérent', 'disabled' => true]);
            }

            if (is_object($user)) {
                if ($user->hasRole('ROLE_USER_MANAGER') || $user->hasRole('ROLE_ADMIN') || $user->hasRole('ROLE_SUPER_ADMIN')) {
                    if ($memberData && $memberData->getId()) { // in not new
                        $form->add('withdrawn', CheckboxType::class, [
                            'label' => 'Compte fermé',
                            'required' => false,
                            'attr' => ['class' => 'filled-in']]);
                        $form->add('frozen', CheckboxType::class, [
                            'label' => 'Compte gelé',
                            'required' => false,
                            'attr' => ['class' => 'filled-in']]);
                    }
                }
            }

            $form->add('mainBeneficiary', BeneficiaryType::class, ['label' => ' ']);

            if ($memberData && !$memberData->getId()) {
                $form->add('lastRegistration', RegistrationType::class, ['label' => ' ', 'data_class' => Registration::class]);
            }
        });
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Membership::class,
        ]);
    }

    public function getBlockPrefix(): string
    {
        return 'App_membership';
    }
}
