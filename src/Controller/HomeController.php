<?php

declare(strict_types=1);

namespace App\Controller;

use App\Enum\ProductCondition;
use App\Repository\CategoryRepository;
use App\Repository\ProductRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home', methods: ['GET'])]
    public function index(ProductRepository $produits, CategoryRepository $categories): Response
    {
        return $this->render('home/index.html.twig', [
            'familles' => $categories->findRootsWithChildren(),
            'nouveautes' => $produits->findLatestActive(8),
            'collection' => $produits->findLatestActive(4, ProductCondition::Vintage),
        ]);
    }
}
