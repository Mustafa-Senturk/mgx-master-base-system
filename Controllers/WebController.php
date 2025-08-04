<?php

namespace Controllers;


class WebController extends BaseController
{


    public function home($request)
    {
     
        $recentPosts = null; // Eğer gönderi yoksa null olarak ayarla
        return $this->render('home.twig', [
            'title' => 'Ana Sayfa',
            'posts' => $recentPosts
        ]);

    }

    public function about($request)
    {

        return $this->render('about.twig', [
            'title' => 'Hakkımızda',
            'company_info' => [
                'name' => 'MgxR1 Framework',
                'description' => 'Modern PHP web geliştirme framework\'ü',
                'founded' => '2025',
                'features' => [
                    'Mgx Router',
                    'Laravel Eloquent ORM',
                    'Twig Template Engine',
                    'Middleware Support'
                ]
            ]
        ]);
    }

    public function contact($request)
    {
        return $this->render('contact.twig', [
            'title' => 'İletişim',
            'contact_info' => [
                'email' => 'info@mgxr1.com',
                'phone' => '+90 555 123 45 67',
                'address' => 'İstanbul, Türkiye'
            ]
        ]);
    }




}
