<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class ImageController extends AbstractController
{
    #[Route('/img/home', name: 'app_img_home')]
    public function home(): Response
    {
        return $this->render('img/home.html.twig');
    }

    #[Route('/img/data/{filename}', name: 'app_image_affiche')]
    public function affiche(Request $request, string $filename): Response
    {
        $path = $this->getParameter('kernel.project_dir') . '/public/images/' . $filename;

        if (!is_file($path)) {
            throw $this->createNotFoundException(sprintf('Image "%s" introuvable.', $filename));
        }

        $mimeType = mime_content_type($path) ?: 'image/jpeg';
        $inline = $request->query->getBoolean('inline', false);

        return new Response(
            file_get_contents($path),
            Response::HTTP_OK,
            [
                'Content-Type' => $mimeType,
                // inline pour ouverture navigateur, sinon telechargement
                'Content-Disposition' => sprintf('%s; filename="%s"', $inline ? 'inline' : 'attachment', $filename),
            ]
        );
    }

    #[Route('/img/menu', name: 'app_img_menu')]
    public function menu(): Response
    {
        $dir = $this->getParameter('kernel.project_dir') . '/public/images';

        $files = array_values(array_filter(scandir($dir), function (string $file) use ($dir) {
            return $file[0] !== '.' && is_file($dir . DIRECTORY_SEPARATOR . $file);
        }));

        return $this->render('img/menu.html.twig', [
            'images' => $files,
        ]);
    }
}
