<?php

declare(strict_types=1);

namespace App\Controller;

use App\Form\Model\PainEntryInput;
use App\Form\PainEntryType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/entries')]
final class EntryController extends AbstractController
{
    #[Route('/new', name: 'app_entry_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $input = new PainEntryInput();
        $form = $this->createForm(PainEntryType::class, $input);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($input->toEntry());
            $entityManager->flush();

            $this->addFlash('success', 'Pain entry saved.');

            return $this->redirectToRoute('app_entry_new');
        }

        // Passing the form makes Symfony answer with 422 on validation errors
        return $this->render('entry/new.html.twig', [
            'form' => $form,
        ]);
    }
}