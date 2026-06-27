<?php

namespace App\DataFixtures;

use App\Entity\Agent;
use App\Entity\CentreGestion;
use App\Entity\Grade;
use App\Entity\Mission;
use App\Entity\Rotation;
use App\Entity\RotationAgent;
use App\Entity\UGF;
use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture
{
    public function __construct(private UserPasswordHasherInterface $hasher) {}

    public function load(ObjectManager $manager): void
    {
        // 1. GRADES
        $gradeData = [
            ['Sergent',        'Sgt', 1],
            ['Sergent-Chef',   'SCH', 2],
            ['Sous-Lieutenant','SLT', 3],
            ['Lieutenant',     'Lt',  4],
            ['Capitaine',      'Cpt', 5],
            ['Commandant',     'Cdt', 6],
        ];
        $grades = [];
        foreach ($gradeData as [$libelle, $code, $ordre]) {
            $g = new Grade();
            $g->setLibelle($libelle)->setCode($code)->setOrdre($ordre)->setActif(true);
            $manager->persist($g);
            $grades[$code] = $g;
        }

        // 2. CENTRES DE GESTION
        $centreData = [
            ['Abidjan',    'ABJ'],
            ['Abengourou', 'ABG'],
            ['Agboville',  'AGB'],
            ['Daloa',      'DAL'],
            ['Gagnoa',     'GAG'],
            ['Bouaké',     'BKE'],
            ['San Pedro',  'SAP'],
            ['Korhogo',    'KOR'],
            ['Man',        'MAN'],
        ];
        $centres = [];
        foreach ($centreData as [$nom, $code]) {
            $c = new CentreGestion();
            $c->setNom($nom)->setCode($code);
            $manager->persist($c);
            $centres[$code] = $c;
        }

        // 3. UGF — base set plus UGFs needed for new agents
        $ugfData = [
            'ABJ' => ['Anguededou', 'Go-Bodi nou', 'Go-Bodienou', 'Port-Gauthier', 'Tamin', 'Kossandji', "N'Zodji", "N'Ganda-N'Ganda"],
            'ABG' => ['Arrah', 'Besso', 'Beki', 'Brassué', 'Brassue', 'Ettrokro', 'Kohodio', 'Songan'],
            'AGB' => ['SOTC', 'Proungbo', 'Yapo-Abbé', 'Seguie', 'Irobo', 'Mopri', 'Ahua'],
            'DAL' => ['Bouaflé-Tos', 'Moyenne Marahoué', 'Dé', 'Haut-Sassandra', 'Kani-Badama Rouge', 'Séguéla'],
            'GAG' => ['Téné', 'Tené', 'Sangoué', 'Okromodou-Sud', 'Okromodou-Nord', 'Marahoué', 'Niouniourou', 'Laouda', 'Sangouéo'],
            'BKE' => ['Bamoro', 'Soungourou', 'Dabakala', 'Katiola', "Poste Avancé Tie-N'diekro"],
            'SAP' => ['Haut Dodo Sud', 'Haut Dodo Nord', 'Rapide Grah Sud', 'Rapide Grah Nord', 'Niégré Sud', 'Niégré Nord', 'Dassioko'],
            'KOR' => ['Badenou', 'Foumbou', 'Tafiré', 'Nougbo', 'Boundiali', 'Dienguélé'],
            'MAN' => ['Duékoué', 'Scio', 'Tiapleu', 'Sangouine', 'Mont Tia', 'Yalo'],
        ];
        $ugfs = [];
        foreach ($ugfData as $cCode => $ugfNames) {
            foreach ($ugfNames as $name) {
                $key = $cCode . '|' . $name;
                if (isset($ugfs[$key])) continue; // skip duplicates
                $u = new UGF();
                $u->setNom($name)->setCentreGestion($centres[$cCode])->setActif(true);
                $manager->persist($u);
                $ugfs[$key] = $u;
            }
        }

        // Helper: find UGF by centre code + name, create if missing
        $getUgf = function(string $c, string $n) use (&$ugfs, $manager, $centres): ?UGF {
            $key = $c . '|' . $n;
            if (isset($ugfs[$key])) return $ugfs[$key];
            // try to find similar key with different accent/spacing
            foreach ($ugfs as $k => $u) {
                if (str_starts_with($k, $c . '|') && mb_strtolower(substr($k, strlen($c)+1)) === mb_strtolower($n)) {
                    return $u;
                }
            }
            // create on the fly
            $u = new UGF();
            $u->setNom($n)->setCentreGestion($centres[$c])->setActif(true);
            $manager->persist($u);
            $ugfs[$key] = $u;
            return $u;
        };

        // 4. AGENTS

        // CG BOUAKÉ
        $agentsBke = [
            ['OKA',       'Amani Simon Pierre',         '934475N', 'Sgt', 'BKE', 'Dabakala',   null],
            ['TOURE',     'Katinan Romaric',             '934637Q', 'Sgt', 'BKE', 'Dabakala',   null],
            ['ZERE',      'Williams',                    '93727J',  'Sgt', 'BKE', null,          null],
            ["M'BOUAFOUE",'Memel David Lewis Joel',      '934435E', 'Sgt', 'BKE', 'Katiola',    null],
            ['YAO',       'Kouame Elvis',                '934682N', 'Sgt', 'BKE', 'Katiola',    null],
            ['SOUMAHORO', 'Brahima',                     '934601V', 'Sgt', 'BKE', 'Soungourou', null],
            ['FOFANA',    'Sie Mamadou',                 '934160W', 'Sgt', 'BKE', 'Soungourou', null],
            ['ISHOLA',    'David Junior',                '934197G', 'Sgt', 'BKE', 'Soungourou', null],
            ['MANE',      'Mohamed Kader',               '934433C', 'Sgt', 'BKE', 'Bamoro',     null],
            ['COULIBALY', 'Salifo',                      '934037A', 'Sgt', 'BKE', 'Bamoro',     null],
        ];

        // CG DALOA
        $agentsDal = [
            ['MEAZIEU',   'Jean-Louis',                  '121406',     'Lt',  'DAL', 'Séguéla',           '07 49 19 21 33', '327 147 U'],
            ['KOUAKOU',   'Loukou Frédéric',             '121283',     'SCH', 'DAL', 'Séguéla',           '07 07 89 40 92', '415 754 V'],
            ['FANNY',     'Sindou',                      '121287',     'SCH', 'DAL', 'Séguéla',           '05 05 39 70 20', '415 646 Z'],
            ['ESSOH',     'Salomon Euphrem',             '120367',     'SCH', 'DAL', 'Séguéla',           '07 68 98 58 93', '325 294 W'],
            ['GNAGO',     'Socoury Arsène',              '121293',     'SCH', 'DAL', 'Haut-Sassandra',    '07 58 43 14 01', '415 662 Z'],
            ['BAMBA',     'Losseni',                     '121324',     'SCH', 'DAL', 'Haut-Sassandra',    '07 07 60 48 00', '415 563 N'],
            ['SOUMAHORO', 'Drissa',                      'DAL121223',  'SCH', 'DAL', 'Haut-Sassandra',    '07 77 27 39 44', '415 890 K'],
            ['TAI',       'Séblé Charles',               '121298',     'SCH', 'DAL', 'Moyenne Marahoué',  '07 58 58 22 77', '415 897 E'],
            ['SANOGO',    'Niafanga Niankara',           '121164',     'SCH', 'DAL', 'Moyenne Marahoué',  '07 07 29 52 09', '415 856 L'],
            ['SIEI',      'Aquilas Hugues',              '121264',     'SCH', 'DAL', 'Dé',                '07 58 19 04 78', '415 863 K'],
        ];

        // CG ABIDJAN — real agents (replaces old stubs)
        $agentsAbj = [
            ['KONE',      'Djakaridja',                  '121497',     'Lt',  'ABJ', 'Anguededou',      '0787439157', null],
            ['KOUASSI',   'Assoro David Michel',          '121108',     'SCH', 'ABJ', 'Anguededou',      '0768111030', null],
            ['DOSSO',     'Kassoum',                      '121212',     'SCH', 'ABJ', 'Anguededou',      '0749255009', null],
            ['SIDIBE',    'Fodé',                         '121176',     'SCH', 'ABJ', "Go-Bodi nou",     '0757076692', null],
            ["N'DRI",     'Alain Parfait',                '937708B',    'Sgt', 'ABJ', 'Port-Gauthier',   '0718639287', null],
            ['KONE',      'Todiana Gédéon',               '934299W',    'Sgt', 'ABJ', 'Port-Gauthier',   '0564756164', null],
            ['BASSEU',    'Topi Ange',                    '121292',     'SCH', 'ABJ', "N'Zodji",         '0709446399', null],
            ['NOUFE',     'Issouf',                       '121288',     'SCH', 'ABJ', "N'Zodji",         '0758738809', null],
            ['KONATE',    'Adama',                        '121090',     'SCH', 'ABJ', 'Kossandji',       '0708613107', null],
            ['YAO',       'Kouabenan Laurent',            '121108B',    'SCH', 'ABJ', "N'Ganda-N'Ganda", '0777343124', null],
        ];

        // CG GAGNOA — new
        $agentsGag = [
            ['KONE',      'Mamadou',                      '121180',     'SCH', 'GAG', 'Téné',            '0709791235', null],
            ['TOURE',     'Issiaka',                      '121099',     'SCH', 'GAG', 'Sangoué',         '0504842447', null],
            ['DIARRA',    'Mory',                         '121095',     'Sgt', 'GAG', 'Sangoué',         '0757249410', null],
            ['AMANI',     'Kanga Narcisse',               '121107',     'SCH', 'GAG', 'Marahoué',        '0759355582', null],
            ['OUATTARA',  'Tidiane Hamed',                '121241',     'SCH', 'GAG', 'Okromodou-Nord',  '0709923215', null],
            ['FOFANA',    'Vassindou',                    '121072',     'SCH', 'GAG', 'Niouniourou',     '0707622870', null],
            ['BRAHIMA',   'Koné',                         '121177',     'SCH', 'GAG', 'Niouniourou',     '0709040896', null],
            ['YAPI',      'Kouao Rodrigue',               '121431',     'SLT', 'GAG', 'Okromodou-Sud',   '0748244501', null],
            ['KOUASSI',   'Sangan Franck',                '121326',     'SCH', 'GAG', 'Sangouéo',        '0778334980', null],
            ['KOUAME',    'Kouadio Arthur',               '121234',     'SCH', 'GAG', 'Téné',            '0777761774', null],
        ];

        // CG ABENGOUROU — new
        $agentsAbg = [
            ['ASSI',      'Bernard Anderson',             '121563',     'SLT', 'ABG', 'Songan',          '0708337103', null],
            ['KOUASSI',   'Kouamé Paul',                  '121110',     'SCH', 'ABG', 'Ettrokro',        '0757351448', null],
            ['TRAORE',    'Drissa',                       '121174',     'SCH', 'ABG', 'Arrah',           '0757049827', null],
            ['SOUMAHORO', 'Daouda',                       '121310',     'SCH', 'ABG', 'Songan',          '0708513190', null],
            ['SORY',      'Koffi',                        '121194',     'SCH', 'ABG', 'Brassué',         '0748414456', null],
            ['TRAORE',    'Ibrahima',                     '121031',     'SCH', 'ABG', 'Besso',           '0749056604', null],
            ['ZIANSIEU',  'Bian Joseph',                  '121280',     'SCH', 'ABG', 'Songan',          '0789501139', null],
            ['SORO',      'Adama',                        '121566',     'SCH', 'ABG', 'Besso',           '0709293431', null],
            ['OUATTARA',  'Nawa Harouna',                 '121221',     'SCH', 'ABG', 'Kohodio',         '0747218032', null],
            ['SOUMAHORO', 'Idrissa',                      '121200',     'SCH', 'ABG', 'Ettrokro',        '0704491372', null],
        ];

        $agents = [];
        foreach (array_merge($agentsBke, $agentsDal, $agentsAbj, $agentsGag, $agentsAbg) as $d) {
            $a = new Agent();
            $a->setNom($d[0])->setPrenoms($d[1])->setMatricule($d[2])
              ->setGrade($grades[$d[3]] ?? null)
              ->setCentreGestion($centres[$d[4]])
              ->setStatut('actif')
              ->setTelephone($d[6] ?? null)
              ->setMatriculeFp($d[7] ?? null);
            if ($d[5]) {
                $ugf = $getUgf($d[4], $d[5]);
                if ($ugf) $a->setUgf($ugf);
            }
            $manager->persist($a);
            $agents[] = $a;
        }

        // 5. MISSION + ROTATION 1
        $mission = new Mission();
        $mission->setNom('Sécurisation FC Yapo-Abbé')
            ->setForetClassee('FC Yapo-Abbé')
            ->setDateDebut(new \DateTime('2025-01-01'))
            ->setDateFinPrevue(new \DateTime('2025-12-31'))
            ->setStatut(Mission::STATUT_EN_COURS)
            ->setDescription('Mission de sécurisation de la forêt classée de Yapo-Abbé.');
        $manager->persist($mission);

        $rotation1 = new Rotation();
        $rotation1->setMission($mission)->setNumeroRotation(1)
            ->setDateDebut(new \DateTime('2025-01-15'))
            ->setDateFin(new \DateTime('2025-04-15'))
            ->setStatut(Rotation::STATUT_ACTIVE)
            ->setCreatedBy('admin');
        $manager->persist($rotation1);

        foreach ($agents as $agent) {
            $ra = new RotationAgent();
            $ra->setRotation($rotation1)->setAgent($agent)
               ->setCentreGestion($agent->getCentreGestion())
               ->setStatut(RotationAgent::STATUT_CONFIRME);
            $manager->persist($ra);
        }

        // 6. UTILISATEURS
        $usersData = [
            ['admin',            'admin@sodefor.ci',    'admin123',    ['ROLE_ADMIN'],  null],
            ['gestionnaire_bke', 'bke@sodefor.ci',     'sodefor2024', ['ROLE_CENTRE'], 'BKE'],
            ['gestionnaire_dal', 'dal@sodefor.ci',     'sodefor2024', ['ROLE_CENTRE'], 'DAL'],
            ['gestionnaire_abj', 'abj@sodefor.ci',     'sodefor2024', ['ROLE_CENTRE'], 'ABJ'],
            ['gestionnaire_agb', 'agb@sodefor.ci',     'sodefor2024', ['ROLE_CENTRE'], 'AGB'],
            ['gestionnaire_gag', 'gag@sodefor.ci',     'sodefor2024', ['ROLE_CENTRE'], 'GAG'],
        ];
        foreach ($usersData as [$username, $email, $password, $roles, $cCode]) {
            $user = new User();
            $user->setUsername($username)->setEmail($email)->setRoles($roles)
                 ->setPassword($this->hasher->hashPassword($user, $password))
                 ->setActif(true);
            if ($cCode) $user->setCentreGestion($centres[$cCode]);
            $manager->persist($user);
        }

        $manager->flush();
    }
}
