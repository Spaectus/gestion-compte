<?php

namespace App\Form;

use League\Bundle\OAuth2ServerBundle\OAuth2Grants;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use App\Entity\Service;

class ClientType extends AbstractType
{
    /** @var string[] */
    private $supportedScopes;

    /**
     * @param string[] $supportedScopes the scopes of the OAuth2 server
     */
    public function __construct(array $supportedScopes)
    {
        $this->supportedScopes = array_values($supportedScopes);
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('urls', TextType::class, ['label' => 'return url(s)', 'attr' => [
            'placeholder' => 'https://www.example.com/a,https://www.example.com/b',
        ]])
            ->add('grant_types', ChoiceType::class, ['choices'  => [
                OAuth2Grants::AUTHORIZATION_CODE => OAuth2Grants::AUTHORIZATION_CODE,
                OAuth2Grants::IMPLICIT => OAuth2Grants::IMPLICIT,
                OAuth2Grants::PASSWORD => OAuth2Grants::PASSWORD,
                OAuth2Grants::CLIENT_CREDENTIALS => OAuth2Grants::CLIENT_CREDENTIALS,
                OAuth2Grants::REFRESH_TOKEN => OAuth2Grants::REFRESH_TOKEN], 'multiple' => true])
            ->add('scopes', ChoiceType::class, [
                'label' => 'Portées autorisées',
                'help' => 'Ce que les jetons de ce client peuvent ouvrir. oauth_login : connecter un membre. api_... : lire ou écrire par l\'API, à réserver au client créé pour l\'outil concerné.',
                'choices' => array_combine($this->supportedScopes, $this->supportedScopes),
                'multiple' => true,
                'required' => false,
            ])
            ->add('service', EntityType::class, [
                'class' => Service::class,
                'choice_label'     => 'name',
                'multiple'     => false,
                'required' => true,
                'label' => 'Service',
            ])
        ;
    }
}
