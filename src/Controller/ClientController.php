<?php

namespace App\Controller;

use App\Entity\Client;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\PasswordHasherInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use App\Entity\Service;
use App\Entity\Task;
use App\Form\ClientType;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\Request;
use Sensio\Bundle\FrameworkExtraBundle\Configuration\Security;
use Symfony\Component\Form\FormInterface;

/**
 * Task controller.
 */
#[Route(path: 'admin/clients')]
class ClientController extends AbstractController
{
    /**
     * @var EntityManagerInterface
     */
    private $entityManager;

    /**
     * @var PasswordHasherInterface hashes the secrets of the clients, as the OAuth2 server checks them
     */
    private $secretHasher;

    public function __construct(
        EntityManagerInterface $entityManager,
        #[Autowire(service: 'league.oauth2_server.password_hasher')]
        PasswordHasherInterface $secretHasher
    ) {
        $this->entityManager = $entityManager;
        $this->secretHasher = $secretHasher;
    }

    /**
     * Lists all clients.
     *
     * @Security("is_granted('ROLE_SUPER_ADMIN')")
     */
    #[Route(path: '/', name: 'client_list', methods: ['GET'])]
    public function listAction()
    {
        $clients = $this->entityManager->getRepository(Client::class)->findAll();

        return $this->render('admin/client/list.html.twig', ['clients' => $clients]);
    }

    /**
     * Add new Client //todo put this auto in service création.
     *
     * @Security("is_granted('ROLE_ADMIN')")
     */
    #[Route(path: '/new', name: 'client_new', methods: ['GET', 'POST'])]
    public function newAction(Request $request)
    {

        $form = $this->createForm(ClientType::class);
        $form->get('scopes')->setData([Client::DEFAULT_SCOPE]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $urls = $form->get('urls')->getData();
            $service = $form->get('service')->getData();

            // The secret is only stored hashed: this is the only time it can be read
            $secret = bin2hex(random_bytes(32));
            $client = new Client($service ? $service->getName() : '', null, $this->secretHasher->hash($secret));
            $client->setRedirectUriStrings(explode(',', $urls));
            $client->setGrantNames($form->get('grant_types')->getData());
            $client->setAllowedScopes($form->get('scopes')->getData());
            $client->setService($service);
            $this->entityManager->persist($client);
            $this->entityManager->flush();

            $this->addFlash('success', sprintf('Le client a bien été créé ! Identifiant : %s, secret : %s (à noter maintenant : il ne sera plus affiché).', $client->getIdentifier(), $secret));

            return $this->redirectToRoute('client_list');
        }

        return $this->render('admin/client/new.html.twig', [
            'form' => $form->createView(),
        ]);

    }

    /**
     * edit client.
     *
     * @Security("is_granted('ROLE_SUPER_ADMIN')")
     */
    #[Route(path: '/{id}/edit', name: 'client_edit', methods: ['GET', 'POST'])]
    public function editAction(Request $request, Client $client)
    {

        $em = $this->entityManager;
        $form = $this->createForm(ClientType::class);
        $form->get('urls')->setData($client->getUrls());
        $form->get('grant_types')->setData($client->getGrantNames());
        $form->get('scopes')->setData($client->getAllowedScopes());
        $form->get('service')->setData($client->getService());

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $urls = $form->get('urls')->getData();
            $client->setRedirectUriStrings(explode(',', $urls));
            $service = $form->get('service')->getData();
            $client->setService($service);
            $grant_types = $form->get('grant_types')->getData();
            $client->setGrantNames($grant_types);
            $client->setAllowedScopes($form->get('scopes')->getData());

            $em->persist($client);
            $em->flush();

            $this->addFlash('success', 'Le client a bien été édité !');

            return $this->redirectToRoute('client_list');

        }
        if ($form->isSubmitted()) {
            foreach ($form->getErrors(true) as $key => $error) {
                $this->addFlash('error', 'Erreur ' . ($key + 1) . ' : ' . $error->getMessage());
            }
        }

        $delete_form = $this->getDeleteForm($client);

        return $this->render('admin/client/edit.html.twig', [
            'form' => $form->createView(),
            'delete_form' => $delete_form->createView(),
        ]);

    }

    /**
     * delete client.
     *
     * @Security("is_granted('ROLE_SUPER_ADMIN')")
     */
    #[Route(path: '/{id}', name: 'client_delete', methods: ['DELETE'])]
    public function deleteAction(Request $request, Client $client)
    {

        $form = $this->getDeleteForm($client);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em = $this->entityManager;
            $em->remove($client);
            $em->flush();

            $this->addFlash('success', 'Le client a bien été supprimé !');
        }

        return $this->redirectToRoute('client_list');
    }

    /**
     * @return FormInterface
     */
    protected function getDeleteForm(Client $client)
    {
        return $this->createFormBuilder()
            ->setAction($this->generateUrl('client_delete', ['id' => $client->getIdentifier()]))
            ->setMethod('DELETE')
            ->getForm()
        ;
    }
}
