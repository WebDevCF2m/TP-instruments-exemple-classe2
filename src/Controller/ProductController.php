<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Product;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;

final class ProductController extends AbstractController
{
    #[Route('/produit/{id}', name: 'app_produit', requirements: ['id' => Requirement::UUID], methods: ['GET'])]
    public function show(#[MapEntity(expr: 'repository.findActiveWithCategory(id)')] Product $produit): Response
    {
        // Un produit retiré de la vente reste en base (historique des commandes) mais le dépôt ne le renvoie
        // jamais : MapEntity répond alors 404.
        return $this->render('produit/show.html.twig', ['produit' => $produit]);
    }
}
