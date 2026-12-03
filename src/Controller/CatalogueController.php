<?php

declare(strict_types=1);

namespace App\Controller;

use App\Dto\CatalogueFiltre;
use App\Entity\Category;
use App\Enum\CatalogueTri;
use App\Enum\ProductCondition;
use App\Service\CatalogueService;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;
use Symfony\Component\Routing\Attribute\Route;

final class CatalogueController extends AbstractController
{
    public function __construct(
        private readonly CatalogueService $catalogue,
    ) {
    }

    #[Route('/catalogue', name: 'app_catalogue', methods: ['GET'])]
    public function index(#[MapQueryString] CatalogueFiltre $filtre = new CatalogueFiltre()): Response
    {
        return $this->afficher($filtre, null);
    }

    #[Route('/catalogue/{slug}', name: 'app_catalogue_categorie', requirements: ['slug' => '[a-z0-9-]+'], methods: ['GET'])]
    public function categorie(
        #[MapEntity(expr: 'repository.findOneBySlugWithParent(slug)')] Category $categorie,
        #[MapQueryString] CatalogueFiltre $filtre = new CatalogueFiltre(),
    ): Response {
        return $this->afficher($filtre, $categorie);
    }

    private function afficher(CatalogueFiltre $filtre, ?Category $categorie): Response
    {
        $page = $this->catalogue->lister($filtre, $categorie);

        if ($page->estHorsBornes()) {
            throw $this->createNotFoundException('Cette page du catalogue n\'existe pas.');
        }

        return $this->render('catalogue/index.html.twig', [
            'categorie' => $categorie,
            'page' => $page,
            'filtre' => $filtre,
            'tris' => CatalogueTri::cases(),
            'etats' => ProductCondition::cases(),
        ]);
    }
}
