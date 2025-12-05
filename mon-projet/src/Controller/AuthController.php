<?php

namespace App\Controller;

use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class AuthController extends AbstractController
{
    public function __construct(
        private readonly UserRepository $userRepository,
        private readonly EntityManagerInterface $em,
    ) {
    }

    #[Route('/register', name: 'app_register', methods: ['GET', 'POST'])]
    public function register(Request $request): Response
    {
        $data = [
            'email' => (string) $request->request->get('email', ''),
            'password1' => '',
            'password2' => '',
        ];
        $errors = [];
        $locale = $request->getPreferredLanguage(['fr', 'en']) ?? 'en';
        $passwordPattern = '^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).{8,}$';
        $messages = [
            'invalid_email' => $locale === 'fr' ? 'Email invalide.' : 'Invalid email.',
            'password_required' => $locale === 'fr'
                ? 'Les deux champs mot de passe sont requis.'
                : 'Both password fields are required.',
            'password_mismatch' => $locale === 'fr'
                ? 'Les mots de passe doivent etre identiques.'
                : 'Passwords must match.',
            'password_invalid' => $locale === 'fr'
                ? 'Mot de passe invalide : 8 caracteres mini avec une majuscule, une minuscule et un chiffre.'
                : 'Invalid password: minimum 8 chars with one uppercase, one lowercase, and one digit.',
            'email_taken' => $locale === 'fr'
                ? 'Cet email est deja utilise.'
                : 'This email is already used.',
        ];
        $passwordHint = $locale === 'fr'
            ? 'Mot de passe : au moins 8 caracteres, avec une majuscule, une minuscule et un chiffre.'
            : 'Password: at least 8 characters, with one uppercase, one lowercase, and one digit.';

        if ($request->isMethod('POST')) {
            $data['password1'] = (string) $request->request->get('password1', '');
            $data['password2'] = (string) $request->request->get('password2', '');

            if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
                $errors[] = $messages['invalid_email'];
            }

            if ($data['password1'] === '' || $data['password2'] === '') {
                $errors[] = $messages['password_required'];
            } elseif ($data['password1'] !== $data['password2']) {
                $errors[] = $messages['password_mismatch'];
            } elseif (!preg_match('/' . $passwordPattern . '/', $data['password1'])) {
                $errors[] = $messages['password_invalid'];
            }

            // Verifier unicite email
            if (empty($errors) && $this->userRepository->findOneBy(['email' => $data['email']])) {
                $errors[] = $messages['email_taken'];
            }

            if (empty($errors)) {
                $user = new User();
                $user->setEmail($data['email']);
                $user->setPassword($data['password1']); // En clair, selon l'enonce (pas de Security)

                $this->em->persist($user);
                $this->em->flush();

                return $this->redirectToRoute('app_register_thanks', [
                    'login' => $data['email'],
                ]);
            }
        }

        return $this->render('auth/register.html.twig', [
            'data' => $data,
            'errors' => $errors,
            'password_pattern' => $passwordPattern,
            'password_hint' => $passwordHint,
        ]);
    }

    #[Route('/register/merci/{login}', name: 'app_register_thanks')]
    public function thanks(Request $request, string $login): Response
    {
        $locale = $request->getPreferredLanguage(['fr', 'en']) ?? 'en';
        $title = $locale === 'fr'
            ? sprintf('Merci %s pour votre inscription', $login)
            : sprintf('Thank you %s for signing up', $login);
        $body = $locale === 'fr'
            ? 'Votre inscription est bien prise en compte.'
            : 'Your registration has been recorded.';

        return $this->render('auth/thanks.html.twig', [
            'login' => $login,
            'title' => $title,
            'body' => $body,
        ]);
    }

    #[Route('/login', name: 'app_login', methods: ['GET', 'POST'])]
    public function login(Request $request): Response
    {
        $session = $request->getSession();

        $locale = $request->getPreferredLanguage(['fr', 'en']) ?? 'en';
        $messages = [
            'missing' => $locale === 'fr'
                ? 'Merci de saisir email et mot de passe.'
                : 'Please enter email and password.',
            'invalid' => $locale === 'fr'
                ? 'Identifiants invalides.'
                : 'Invalid credentials.',
        ];

        $data = [
            'email' => (string) $request->request->get('email', ''),
            'password' => '',
        ];
        $errors = [];

        if ($request->isMethod('POST')) {
            $data['password'] = (string) $request->request->get('password', '');

            if ($data['email'] === '' || $data['password'] === '') {
                $errors[] = $messages['missing'];
            } else {
                $user = $this->userRepository->findOneBy(['email' => $data['email']]);
                if (!$user || $user->getPassword() !== $data['password']) {
                    $errors[] = $messages['invalid'];
                } else {
                    $session->set('auth_logged_in', true);
                    $session->set('auth_login', $user->getEmail());
                    $session->set('auth_user_id', $user->getId());

                    return $this->redirectToRoute('app_img_home');
                }
            }
        }

        return $this->render('auth/login.html.twig', [
            'data' => $data,
            'errors' => $errors,
        ]);
    }

    #[Route('/logout', name: 'app_logout')]
    public function logout(Request $request): Response
    {
        $session = $request->getSession();
        $session->remove('auth_logged_in');
        $session->remove('auth_login');
        $session->remove('auth_user_id');

        return $this->redirectToRoute('app_img_home');
    }

    #[Route('/user/liste', name: 'app_user_list')]
    public function listUsers(Request $request): Response
    {
        $session = $request->getSession();
        if (!$session->get('auth_logged_in')) {
            return $this->redirectToRoute('app_login');
        }

        $locale = $request->getPreferredLanguage(['fr', 'en']) ?? 'en';
        $title = $locale === 'fr' ? 'Liste des utilisateurs' : 'User list';
        $subtitle = $locale === 'fr'
            ? 'Utilisateurs enregistres'
            : 'Registered users';

        $users = $this->userRepository->findAll();

        return $this->render('user/list.html.twig', [
            'users' => $users,
            'title' => $title,
            'subtitle' => $subtitle,
        ]);
    }
}
