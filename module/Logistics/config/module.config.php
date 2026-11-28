<?php
namespace Logistics;

use Laminas\Router\Http\Segment;

return array(
    'router' => array(
        'routes' => array(
			'logistics' => array(
				'type'    => 'Segment',
				'options' => array(
					'route'    => '/lg[/:action[/:id]]',
					'constraints' => array(
								'action'     => '[a-zA-Z][a-zA-Z0-9_-]*',
								'id'     	 => '[a-zA-Z0-9_-]*',
							),
					'defaults' => array(
						'controller' => Controller\IndexController::class,
						'action'        => 'index',
					),
				),
			),
			'masters' => array(
				'type'    => 'Segment',
				'options' => array(
					'route'    => '/masters[/:action[/:id]]',
					'constraints' => array(
								'action'     => '[a-zA-Z][a-zA-Z0-9_-]*',
								'id'     	 => '[a-zA-Z0-9_-]*',
							),
					'defaults' => array( 
						'controller' => Controller\CustomermasterController::class,
						'action'        => 'cusmaster',
					),
				),
			),
			'lreport' => [
				'type'    => Segment::class,
				'options'   => [
					'route'       => '/lreport[/:action][/:id]',
					'constraints' => [
							'action'     => '[a-zA-Z][a-zA-Z0-9_-]*',
							'id'     	 => '[a-zA-Z0-9_-]*',
					],  
					'defaults' => [
						'controller' => Controller\LogisticreportController::class,
						'action'     => 'lreports',
					],
				],
			], 
			'exportmaster' => array(
				'type'    => 'Segment',
				'options' => array(
					'route'    => '/exportmaster[/:action[/:id]]',
					'constraints' => array(
								'action'     => '[a-zA-Z][a-zA-Z0-9_-]*',
								'id'     	 => '[a-zA-Z0-9_-]*',
							),
					'defaults' => array( 
						'controller' => Controller\ExportmasterController::class,
						'action'        => 'exportmaster',
					),
				),
			),
			
			'logic' => [
				'type'    => Segment::class,
				'options'   => [
					'route'       => '/logic[/:action][/:id]',
					'constraints' => [
							'action'     => '[a-zA-Z][a-zA-Z0-9_-]*',
							'id'     	 => '[a-zA-Z0-9_-]*',
					],  
					'defaults' => [
						'controller' => Controller\LogicsController::class,
						'action'     => 'bill',
					],
					
				],
			],  
			  



			'logreports' => [
				'type'    => Segment::class,
				'options'   => [
					'route'       => '/logreports[/:action][/:id]',
					'constraints' => [
							'action'     => '[a-zA-Z][a-zA-Z0-9_-]*',
							'id'     	 => '[a-zA-Z0-9_-]*',
					],  
					'defaults' => [
						'controller' => Controller\LogicsController::class,
						'action'     => 'individualreport',
					],
				],
			],  

			'export' => [
				'type'    => Segment::class,
				'options'   => [
					'route'       => '/export[/:action][/:id]',
					'constraints' => [
							'action'     => '[a-zA-Z][a-zA-Z0-9_-]*',
							'id'     	 => '[a-zA-Z0-9_-]*',
					],  
					'defaults' => [
						'controller' => Controller\ExportController::class,
						'action'     => 'exportform',
					],
				],
			],  


			'export' => [
				'type'    => Segment::class,
				'options'   => [
					'route'       => '/export[/:action][/:id]',
					'constraints' => [
							'action'     => '[a-zA-Z][a-zA-Z0-9_-]*',
							'id'     	 => '[a-zA-Z0-9_-]*',
					],  
					'defaults' => [
						'controller' => Controller\ExportController::class,
						'action'     => 'reexportform',
					],
				],
			],  
			
			// 'billing' => [
			// 	'type'    => Segment::class,
			// 	'options'   => [
			// 		'route'       => '/billing[/:action][/:id]',
			// 		'constraints' => [
			// 				'action'     => '[a-zA-Z][a-zA-Z0-9_-]*',
			// 				'id'     	 => '[a-zA-Z0-9_-]*',
			// 		],  
			// 		'defaults' => [
			// 			'controller' => Controller\BillController::class,
			// 			'action'     => 'bill',
			// 		],
			// 	],
			// ],  
			'target' => [
				'type'    => Segment::class,
				'options'   => [
					'route'       => '/target[/:action][/:id]',
					'constraints' => [
							'action'     => '[a-zA-Z][a-zA-Z0-9_-]*',
							'id'     	 => '[a-zA-Z0-9_-]*',
					],  
					'defaults' => [
						'controller' => Controller\TargetController::class,
						'action'     => 'index',
					],
				],
			],  

		),
	),	
	'view_manager' => [
        'template_path_stack' => [
            'album' => __DIR__ . '/../view',
        ],
    ],
);