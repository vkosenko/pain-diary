<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Entry;
use App\Enum\BodyRegion;
use App\Enum\EntrySort;
use App\Enum\SortDirection;
use App\Form\Model\PainEntryInput;
use App\Form\PainEntryType;
use App\Repository\EntryRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;

#[Route('/entries')]
final class EntryController extends AbstractController
{
     /**
     * @param array<mixed> $regions raw query values, validated below
     */
    #[Route('', name: 'app_entry_index', methods: ['GET'])]
    public function index(
        EntryRepository $entryRepository,
        #[MapQueryParameter] int $page = 1,
        #[MapQueryParameter] string $sort = '',
        #[MapQueryParameter] string $direction = '',
         #[MapQueryParameter] array $regions = [],
    ): Response {
        // Unknown values fall back to defaults instead of producing errors
        $sortBy = EntrySort::tryFrom($sort) ?? EntrySort::StartedAt;
        $sortDirection = SortDirection::tryFrom($direction) ?? SortDirection::Desc;
        // Keep only valid region values, ignore unknown ones
        $regionFilter = array_values(array_filter(array_map(
            static fn (mixed $value): ?BodyRegion => \is_string($value) ? BodyRegion::tryFrom($value) : null,
            $regions,
        )));

        $result = $entryRepository->findPaginated($page, $sortBy, $sortDirection, $regionFilter);

        return $this->render('entry/index.html.twig', [
            'result' => $result,
            'sort' => $sortBy,
            'direction' => $sortDirection,
            'selectedRegions' => $regionFilter,
            'allRegions' => BodyRegion::cases(),
            // Current list state, reused for sort/pagination/delete links
            'query' => array_filter([
                'sort' => $sortBy->value,
                'direction' => $sortDirection->value,
                'regions' => array_map(static fn (BodyRegion $r): string => $r->value, $regionFilter),
                'page' => $result->page,
            ]),
        ]);
    }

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

            return $this->redirectToRoute('app_entry_index');
        }

        // Passing the form makes Symfony answer with 422 on validation errors
        return $this->render('entry/new.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_entry_edit', requirements: ['id' => Requirement::POSITIVE_INT], methods: ['GET', 'POST'])]
    public function edit(Entry $entry, Request $request, EntityManagerInterface $entityManager): Response
    {
        $input = PainEntryInput::fromEntry($entry);
        $form = $this->createForm(PainEntryType::class, $input);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $input->applyTo($entry);
            $entityManager->flush();

            $this->addFlash('success', 'Entry updated.');

            return $this->redirectToRoute('app_entry_index');
        }

        return $this->render('entry/edit.html.twig', [
            'form' => $form,
            'entry' => $entry,
        ]);
    }

    #[Route('/{id}/delete', name: 'app_entry_delete', requirements: ['id' => Requirement::POSITIVE_INT], methods: ['POST'])]
    public function delete(Entry $entry, Request $request, EntityManagerInterface $entityManager): Response
    {
        $token = $request->getPayload()->getString('_token');
        if (!$this->isCsrfTokenValid('delete-entry-'.$entry->getId(), $token)) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        $entityManager->remove($entry);
        $entityManager->flush();

        $this->addFlash('success', 'Entry deleted.');

        // Return to the same page, sorting and filter
        return $this->redirectToRoute('app_entry_index', $request->query->all());
    }
}