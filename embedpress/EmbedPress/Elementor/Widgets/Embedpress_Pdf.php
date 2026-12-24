<?php

namespace EmbedPress\Elementor\Widgets;

use Elementor\Core\Kits\Documents\Tabs\Global_Colors;
use Elementor\Core\Kits\Manager;
use Elementor\Plugin;


use \Elementor\Controls_Manager as Controls_Manager;
use \Elementor\Modules\DynamicTags\Module as TagsModule;
use \Elementor\Widget_Base as Widget_Base;
use EmbedPress\Includes\Classes\DynamicFieldResolver;
use EmbedPress\Includes\Classes\Helper;
use EmbedPress\Includes\Traits\Branding;



(defined('ABSPATH')) or die("No direct script access allowed.");

class Embedpress_Pdf extends Widget_Base
{

    use Branding;
    protected $pro_class = '';
    protected $pro_text = '';
    public function get_name()
    {
        return 'embedpress_pdf';
    }

    public function get_title()
    {
        return esc_html__('EmbedPress PDF', 'embedpress');
    }

    public function get_categories()
    {
        return ['embedpress'];
    }

    public function get_custom_help_url()
    {
        return 'https://embedpress.com/documentation';
    }

    public function get_icon()
    {
        return 'icon-pdf';
    }

    public function get_style_depends()
    {
        return [
            'embedpress-elementor-css',
            'embedpress-css',
        ];
    }

    public function get_script_depends()
    {
		$handles = [];

		$handles[] = 'embedpress-pdfobject';
		$handles[] = 'embedpress-front';

		return $handles;
    }

    /**
     * Get widget keywords.
     *
     * Retrieve the list of keywords the widget belongs to.
     *
     * @return array Widget keywords.
     * @since 2.5.5
     * @access public
     *
     */
    public function get_keywords()
    {
        return ['embedpress', 'pdf', 'doc', 'embedpress-document'];
    }


    /**
	 * Performance Settings Section
	 */
	public function init_performance_controls()
	{
		// Get global lazy load setting
		$g_settings = get_option(EMBEDPRESS_PLG_NAME, []);
		$lazy_load_default = isset($g_settings['g_lazyload']) && $g_settings['g_lazyload'] == 1 ? 'yes' : '';

		$this->start_controls_section(
			'embedpress_performance_section',
			[
				'label' => __('Performance', 'embedpress'),
			]
		);

		$this->add_control(
			'enable_lazy_load',
			[
				'label' => sprintf(__('Enable Lazy Loading %s', 'embedpress'), $this->pro_text),
				'type' => \Elementor\Controls_Manager::SWITCHER,
				'label_on' => __('Yes', 'embedpress'),
				'label_off' => __('No', 'embedpress'),
				'return_value' => 'yes',
				'default' => $lazy_load_default,
				'description' => __('Load iframe only when it enters the viewport for better performance', 'embedpress'),
				'classes' => $this->pro_class,
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Per-embed toggles for the visitor view-count / download-count badge.
	 * Default on; the frontend script honours the global option as the master
	 * gate and treats these switches as a per-embed opt-out.
	 */
	public function init_stats_controls()
	{
		$this->start_controls_section(
			'embedpress_stats_section',
			[
				'label' => __('Engagement Stats', 'embedpress'),
			]
		);

		$this->add_control(
			'embedpress_pdf_show_view_count',
			[
				'label'        => __('Show View Count', 'embedpress'),
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'label_on'     => __('Show', 'embedpress'),
				'label_off'    => __('Hide', 'embedpress'),
				'return_value' => 'yes',
				'default'      => '',
				'description'  => __('Display the visitor view counter on this embed.', 'embedpress'),
			]
		);

		$this->add_control(
			'embedpress_pdf_show_download_count',
			[
				'label'        => __('Show Download Count', 'embedpress'),
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'label_on'     => __('Show', 'embedpress'),
				'label_off'    => __('Hide', 'embedpress'),
				'return_value' => 'yes',
				'default'      => '',
				'description'  => __('Display the download counter on this embed.', 'embedpress'),
			]
		);

		// Count badge position. The control is a Pro feature — free installs
		// keep the default 'below' (the dropdown is disabled via pro_class);
		// Pro unlocks the six placements. Mirrors the Gutenberg blocks.
		$this->add_control(
			'embedpress_pdf_count_position',
			[
				'label'     => sprintf(__('Count Position %s', 'embedpress'), $this->pro_text),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'below',
				'classes'   => $this->pro_class,
				'options'   => [
					'below'        => __('Below — Left (default)', 'embedpress'),
					'below-center' => __('Below — Center', 'embedpress'),
					'below-right'  => __('Below — Right', 'embedpress'),
					'above-left'   => __('Above — Left', 'embedpress'),
					'above-center' => __('Above — Center', 'embedpress'),
					'above-right'  => __('Above — Right', 'embedpress'),
				],
				'description' => __('Where the count badge sits relative to the embed.', 'embedpress'),
				'condition'   => [
					'embedpress_pdf_show_view_count' => 'yes',
				],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Build the per-embed stats override attribute string for inline echoing.
	 * Emits an explicit ` data-ep-views="on|off" data-ep-downloads="on|off"` so
	 * the frontend lets the per-embed toggle win over the global option:
	 * "on" -> show this counter, "off" -> hide it. Counters default off.
	 */
	private function get_stats_optout_attrs($settings)
	{
		$view = (isset($settings['embedpress_pdf_show_view_count']) && $settings['embedpress_pdf_show_view_count'] === 'yes') ? 'on' : 'off';
		$download = (isset($settings['embedpress_pdf_show_download_count']) && $settings['embedpress_pdf_show_download_count'] === 'yes') ? 'on' : 'off';
		$attrs = ' data-ep-views="' . $view . '" data-ep-downloads="' . $download . '"';

		// Saved badge position marker (same as the block's save() output).
		// Free's ep-view-count.js always places the badge below the embed;
		// alternative placements are applied by Pro.
		$position = isset($settings['embedpress_pdf_count_position']) ? (string) $settings['embedpress_pdf_count_position'] : 'below';
		if ($position !== 'below') {
			$attrs .= ' data-ep-count-position="' . esc_attr($position) . '"';
		}

		return $attrs;
	}

    protected function register_controls()
    {
        $class = 'embedpress-pro-control not-active';
        $text =  '<sup class="embedpress-pro-label" style="color:red">' . __('Pro', 'embedpress') . '</sup>';
        $this->pro_class = apply_filters('embedpress/pro_class', $class);
        $this->pro_text = apply_filters('embedpress/pro_text', $text);

        /**
         * EmbedPress Content Settings
         */
        $this->start_controls_section(
            'embedpress_content_settings',
            [
                'label' => esc_html__('General', 'embedpress'),
            ]
        );

        $this->add_control(
            'embedpress_pdf_type',
            [
                'label'   => __('Document Type', 'embedpress'),
                'type'    => Controls_Manager::SELECT,
                'default' => 'file',
                'options' => [
                    'file' => __('File', 'embedpress'),
                    'url'  => __('URL', 'embedpress')
                ],
            ]
        );

        $this->add_control(
            'embedpress_pdf_file_link_from',
            [
                'label'   => __( 'URL From', 'embedpress' ),
                'type'    => Controls_Manager::SELECT,
                'default' => 'external',
                'options' => [
                    'self' => __( 'Self', 'embedpress' ),
                    'external'  => __( 'External', 'embedpress' )
                ],
                'condition' => [
                    'embedpress_pdf_type' => 'url'
                ]
            ]
        );

        $this->add_control(
            'embedpress_pdf_Uploader',
            [
                'label'       => __('Upload File', 'embedpress'),
                'type'        => Controls_Manager::MEDIA,
                'dynamic'     => [
                    'active'     => true,
                    'categories' => [
                        TagsModule::MEDIA_CATEGORY,
                    ],
                ],
                'media_type'  => [
                    'application/pdf',
                ],
                'description' => __(
                    'Upload a file or pick one from your media library for embed. Supported File Type: PDF',
                    'embedpress'
                ),
                'condition'   => [
                    'embedpress_pdf_type' => 'file'
                ],
            ]
        );

        $this->add_control(
            'embedpress_pdf_file_link',
            [
                'label'         => __('URL', 'embedpress'),
                'type'          => Controls_Manager::URL,
                'placeholder'   => __('https://your-link.com/file.pdf', 'embedpress'),
                'dynamic'     => [
					'active' => true,
				],
                'show_external' => false,
                'dynamic'     => [
					'active' => true,
				],
                'default'       => [
                    'url' => ''
                ],
                'condition'     => [
                    'embedpress_pdf_type' => 'url'
                ],
            ]
        );


        $this->add_control(
            'embedpress_pdf_viewer_style',
            [
                'label'   => __('Viewer Style', 'embedpress'),
                'type'    => Controls_Manager::SELECT,
                'default' => 'modern',
                'options' => [
                    'modern'        => __('Modern', 'embedpress'),
                    'flip-book' => __('Flip Book', 'embedpress'),
                ],
                'conditions' => [
                    'relation' => 'or',
                    'terms' => [
                        ['name' => 'embedpress_pdf_type', 'operator' => '===', 'value' => 'file'],
                        ['name' => 'embedpress_pdf_file_link_from', 'operator' => '===', 'value' => 'self'],
                    ],
                ],
            ]
        );

        $this->add_control(
            'embedpress_pdf_display_mode',
            [
                'label'   => __('Display Mode', 'embedpress'),
                'type'    => Controls_Manager::SELECT,
                'default' => 'inline',
                'options' => [
                    'inline'   => __('Inline Viewer', 'embedpress'),
                    'lightbox' => __('Thumbnail + Lightbox', 'embedpress'),
                    'button'   => __('Button + Lightbox', 'embedpress'),
                    'link'     => __('Link + Lightbox', 'embedpress'),
                    'text'     => __('Text + Lightbox', 'embedpress'),
                ],
                'conditions' => [
                    'relation' => 'or',
                    'terms' => [
                        ['name' => 'embedpress_pdf_type', 'operator' => '===', 'value' => 'file'],
                        ['name' => 'embedpress_pdf_file_link_from', 'operator' => '===', 'value' => 'self'],
                    ],
                ],
            ]
        );

        $this->add_control(
            'embedpress_pdf_lightbox_thumbnail',
            [
                'label'   => sprintf(__('Custom Thumbnail %s', 'embedpress'), $this->pro_text),
                'type'    => Controls_Manager::MEDIA,
                'default' => ['url' => ''],
                'condition' => [
                    'embedpress_pdf_display_mode' => 'lightbox',
                ],
                'classes' => $this->pro_class,
            ]
        );

        $this->add_control(
            'embedpress_pdf_lightbox_align',
            [
                'label'   => __('Thumbnail Alignment', 'embedpress'),
                'type'    => Controls_Manager::CHOOSE,
                'options' => [
                    'left'   => ['title' => __('Left', 'embedpress'), 'icon' => 'eicon-text-align-left'],
                    'center' => ['title' => __('Center', 'embedpress'), 'icon' => 'eicon-text-align-center'],
                    'right'  => ['title' => __('Right', 'embedpress'), 'icon' => 'eicon-text-align-right'],
                ],
                'default' => 'left',
                'condition' => [
                    'embedpress_pdf_display_mode' => 'lightbox',
                ],
            ]
        );

        $this->add_control(
            'embedpress_pdf_trigger_text',
            [
                'label'   => __('Display Text', 'embedpress'),
                'type'    => Controls_Manager::TEXT,
                // Empty = translated "View PDF" label, resolved in render (#376).
                'default' => '',
                'placeholder' => __('View PDF', 'embedpress'),
                'condition' => [
                    'embedpress_pdf_display_mode' => ['button', 'link', 'text'],
                ],
            ]
        );

        $this->add_control(
            'embedpress_pdf_trigger_color',
            [
                'label'     => __('Text Color', 'embedpress'),
                'type'      => Controls_Manager::COLOR,
                'condition' => [
                    'embedpress_pdf_display_mode' => ['button', 'link', 'text'],
                ],
                'selectors' => [
                    '{{WRAPPER}} .ep-pdf-trigger' => 'color: {{VALUE}};',
                ],
            ]
        );

        $this->add_control(
            'embedpress_pdf_trigger_bg_color',
            [
                'label'     => __('Background Color', 'embedpress'),
                'type'      => Controls_Manager::COLOR,
                'condition' => [
                    'embedpress_pdf_display_mode' => 'button',
                ],
                'selectors' => [
                    '{{WRAPPER}} .ep-pdf-trigger--button' => 'background-color: {{VALUE}};',
                ],
            ]
        );

        $this->add_group_control(
            \Elementor\Group_Control_Typography::get_type(),
            [
                'name'      => 'embedpress_pdf_trigger_typography',
                'label'     => __('Typography', 'embedpress'),
                'condition' => [
                    'embedpress_pdf_display_mode' => ['button', 'link', 'text'],
                ],
                'selector'  => '{{WRAPPER}} .ep-pdf-trigger',
            ]
        );

        $this->add_responsive_control(
            'embedpress_pdf_trigger_padding',
            [
                'label'      => __('Padding', 'embedpress'),
                'type'       => Controls_Manager::DIMENSIONS,
                'size_units' => ['px', 'em', '%'],
                'condition'  => [
                    'embedpress_pdf_display_mode' => 'button',
                ],
                'selectors'  => [
                    '{{WRAPPER}} .ep-pdf-trigger--button' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                ],
            ]
        );

        $this->add_control(
            'embedpress_pdf_trigger_border_radius',
            [
                'label'      => __('Border Radius', 'embedpress'),
                'type'       => Controls_Manager::SLIDER,
                'size_units' => ['px', '%'],
                'range'      => ['px' => ['min' => 0, 'max' => 50]],
                'condition'  => [
                    'embedpress_pdf_display_mode' => 'button',
                ],
                'selectors'  => [
                    '{{WRAPPER}} .ep-pdf-trigger--button' => 'border-radius: {{SIZE}}{{UNIT}};',
                ],
            ]
        );

        $this->add_control(
            'embedpress_pdf_zoom',
            [
                'label'   => __('Zoom', 'embedpress'),
                'type'    => Controls_Manager::SELECT,
                'default' => 'auto',
                'options' => [
                    'auto'        => __('Automatic Zoom', 'embedpress'),
                    'page-actual' => __('Actual Size', 'embedpress'),
                    'page-fit'    => __('Page Fit', 'embedpress'),
                    'page-width'  => __('Page Width', 'embedpress'),
                    'custom'      => __('Custom', 'embedpress'),
                    '50'          => __('50%', 'embedpress'),
                    '75'          => __('75%', 'embedpress'),
                    '100'         => __('100%', 'embedpress'),
                    '125'         => __('125%', 'embedpress'),
                    '150'         => __('150%', 'embedpress'),
                    '200'         => __('200%', 'embedpress'),
                    '300'         => __('300%', 'embedpress'),
                    '400'         => __('400%', 'embedpress'),
                ],
                'condition' => [
                    'embedpress_pdf_viewer_style' => 'modern'
                ]
            ]
        );
        $this->add_control(
            'embedpress_pdf_zoom_custom',
            [
                'label'         => __('Custom Zoom', 'embedpress'),
                'type'          => Controls_Manager::NUMBER,
                'condition'     => [
                    'embedpress_pdf_zoom' => 'custom'
                ],
            ]
        );
        $this->add_control(
            'embedpress_pdf_page_number',
            [
                'label'       => __('Open at Page', 'embedpress'),
                'description' => __('Set the page number to open the PDF at. Visitors can also use ?eppage=N in the URL.', 'embedpress'),
                'type'        => Controls_Manager::NUMBER,
                'default'     => 1,
                'min'         => 1,
            ]
        );
        $this->add_responsive_control(
			'embedpress_elementor_document_width',
			[
				'type' => \Elementor\Controls_Manager::SLIDER,
				'label' => esc_html__( 'Width', 'embedpress' ),
                'size_units' => [ 'px', '%' ],
				'range' => [
					'px' => [
						'min' => 1,
						'max' => 1500,
					],
					'%' => [
						'min' => 1,
						'max' => 100,
					],
				],
				'devices' => [ 'desktop', 'tablet', 'mobile' ],
				// Elementor copies 'default' over 'desktop_default', so this is the
				// desktop default. It used to pair the global pixel width with a
				// '%' unit (600%), which made the viewer 6x its container (#522).
                'default' => [
					'unit' => '%',
                    'size' => 100,
				],
				'tablet_default' => [
					'size' => 400,
					'unit' => 'px',
				],
				'mobile_default' => [
					'size' => 300,
					'unit' => 'px',
				],
				'selectors' => [
                    // max-width keeps each device's width but never lets it pass the container (#522).
                    '{{WRAPPER}} .embedpress-document-embed iframe, {{WRAPPER}} .ep-share-position-bottom .ep-embed-content-wraper'               => 'width: {{SIZE}}{{UNIT}}!important; max-width: min({{SIZE}}{{UNIT}}, 100%)!important',
                    // With the share bar at the bottom the wrapper already carries the width; the iframe fills it instead of applying a % width twice.
                    '{{WRAPPER}} .ep-share-position-bottom .ep-embed-content-wraper iframe' => 'width: 100%!important; max-width: 100%!important',
                    // '{{WRAPPER}} .embedpress-document-embed' => 'width: {{SIZE}}{{UNIT}}; max-width: 100%',
                    // '{{WRAPPER}} .embedpress-document-embed .pdfobject-container' => 'width: {{SIZE}}{{UNIT}} !important; max-width: 100%',
                ],
                'render_type' => 'template',
			]
		);
        $this->add_responsive_control(
			'embedpress_elementor_document_height',
			[
				'type' => \Elementor\Controls_Manager::SLIDER,
				'label' => esc_html__( 'Height', 'embedpress' ),
				'range' => [
					'px' => [
						'min' => 1,
						'max' => 2000,
					],
				],
				'devices' => [ 'desktop', 'tablet', 'mobile' ],
                'default' => [
					'unit' => 'px',
                    'size' => !empty($value = intval(Helper::get_options_value('enableEmbedResizeHeight'))) ? $value : 600,

				],
				'desktop_default' => [
					'unit' => 'px',
                    'size' => 600,
				],
				'tablet_default' => [
					'size' => 400,
					'unit' => 'px',
				],
				'mobile_default' => [
					'size' => 300,
					'unit' => 'px',
				],
				'selectors' => [
                    '{{WRAPPER}} .embedpress-document-embed iframe'               => 'height: {{SIZE}}{{UNIT}}!important;',
                    '{{WRAPPER}} .embedpress-document-embed .pdfobject-container' => 'height: {{SIZE}}{{UNIT}}!important;',
                ],
                'render_type' => 'template',
			]
		);

        $this->add_responsive_control(
            'embedpress_elementor_document_align',
            [
                'label'   => __('Alignment', 'embedpress'),
                'type'    => Controls_Manager::CHOOSE,
                'options' => [
                    'left'   => [
                        'title' => __('Left', 'embedpress'),
                        'icon'  => 'eicon-text-align-left',
                    ],
                    'center' => [
                        'title' => __('Center', 'embedpress'),
                        'icon'  => 'eicon-text-align-center',
                    ],
                    'right'  => [
                        'title' => __('Right', 'embedpress'),
                        'icon'  => 'eicon-text-align-right',
                    ]
                ],
                'prefix_class' => 'elementor%s-align-',
                'default' => '',
            ]
        );

        // Get global powered_by setting
        $g_settings = get_option(EMBEDPRESS_PLG_NAME, []);
        $powered_by_default = isset($g_settings['embedpress_document_powered_by']) && $g_settings['embedpress_document_powered_by'] === 'yes' ? 'yes' : 'no';

        $this->add_control(
            'embedpress_pdf_powered_by',
            [
                'label'        => __('Powered By', 'embedpress'),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('Show', 'embedpress'),
                'label_off'    => __('Hide', 'embedpress'),
                'return_value' => 'yes',
                'default'      => apply_filters('embedpress_document_powered_by_control', $powered_by_default),
                'condition'    => [
                    'embedpress_pdf_display_mode' => 'inline',
                ],
            ]
        );

        $this->init_branding_controls('document');

        $this->end_controls_section();


        /**
         * EmbedPress PDF Control Settings
         */

         $this->start_controls_section(
            'embedpress_pdf_content_settings',
            [
                'label' => esc_html__('Controls', 'embedpress'),
                'conditions' => [
                    'relation' => 'or',
                    'terms' => [
                        ['name' => 'embedpress_pdf_type', 'operator' => '===', 'value' => 'file'],
                        ['name' => 'embedpress_pdf_file_link_from', 'operator' => '===', 'value' => 'self'],
                    ],
                ],
            ]
        );


        $this->add_control(
            'embedpress_theme_mode',
            [
                'label'   => __('Theme', 'embedpress'),
                'type'    => Controls_Manager::SELECT,
                'default' => 'default',
                'options' => [
                    'default' => __('System Default', 'embedpress'),
                    'dark' => __('Dark', 'embedpress'),
                    'light'  => __('Light', 'embedpress'),
                    'custom'  => __('Custom', 'embedpress')
                ],
            ]
        );

        $this->add_control(
			'embedpress_pdf_custom_color',
			[
				'label' => esc_html__( 'Color', 'embedpress' ),
				'type' => \Elementor\Controls_Manager::COLOR,
                // 'default' => Helper::get_options_value('custom_color'),
                'global' => [
					'default' => Global_Colors::COLOR_PRIMARY,
				],
                'condition' => [
                    'embedpress_theme_mode' => 'custom',
                ],
			]
		);

        $this->add_control(
            'pdf_toolbar',
            [
                'label'        => sprintf(__('Toolbar %s', 'embedpress'), $this->pro_text),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('Show', 'embedpress'),
                'label_off'    => __('Hide', 'embedpress'),
                'return_value' => 'yes',
                'default'      => 'yes',
                'classes'     => $this->pro_class,
            ]
        );


        $this->add_control(
            'pdf_toolbar_position',
            [
                'label' => esc_html__('Toolbar Position', 'embedpress'),
                'type' => \Elementor\Controls_Manager::CHOOSE,
                'options' => [
                    'top' => [
                        'title' => esc_html__('Top', 'embedpress'),
                        'icon' => 'eicon-arrow-up',
                    ],
                    'bottom' => [
                        'title' => esc_html__('Bottom', 'embedpress'),
                        'icon' => 'eicon-arrow-down',
                    ],
                ],
                'default' => 'top',
                'toggle' => true,
                'condition' => [
                    'pdf_toolbar' => 'yes',
                    'embedpress_pdf_viewer_style' => 'modern',
                ],
            ]
        );
        $this->add_control(
            'flipbook_toolbar_position',
            [
                'label' => esc_html__('Toolbar Position', 'embedpress'),
                'type' => \Elementor\Controls_Manager::CHOOSE,
                'options' => [
                    'top' => [
                        'title' => esc_html__('Top', 'embedpress'),
                        'icon' => 'eicon-arrow-up',
                    ],
                    'bottom' => [
                        'title' => esc_html__('Bottom', 'embedpress'),
                        'icon' => 'eicon-arrow-down',
                    ],
                ],
                'default' => 'bottom',
                'toggle' => true,
                'condition' => [
                    'pdf_toolbar' => 'yes',
                    'embedpress_pdf_viewer_style' => 'flip-book',
                ],
            ]
        );


        $this->add_control(
            'pdf_print_download',
            [
                'label'        => sprintf(__('Print/Download %s', 'embedpress'), $this->pro_text),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('Show', 'embedpress'),
                'label_off'    => __('Hide', 'embedpress'),
                'return_value' => 'yes',
                'default'      => 'yes',
                'classes'     => $this->pro_class,
                'condition' => [
                    'pdf_toolbar' => 'yes',
                ],
            ]
        );



        $this->add_control(
            'pdf_zoom_in',
            [
                'label'        => __('Zoom In', 'embedpress'),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('Show', 'embedpress'),
                'label_off'    => __('Hide', 'embedpress'),
                'return_value' => 'yes',
                'default'      => 'yes',
                'condition' => [
                    'pdf_toolbar' => 'yes',
                    'embedpress_pdf_viewer_style' => 'flip-book',
                ],
            ]
        );
        $this->add_control(
            'pdf_zoom_out',
            [
                'label'        => __('Zoom Out', 'embedpress'),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('Show', 'embedpress'),
                'label_off'    => __('Hide', 'embedpress'),
                'return_value' => 'yes',
                'default'      => 'yes',
                'condition' => [
                    'pdf_toolbar' => 'yes',
                    'embedpress_pdf_viewer_style' => 'flip-book',
                ],
            ]
        );
        $this->add_control(
            'pdf_fit_view',
            [
                'label'        => __('Fit View', 'embedpress'),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('Show', 'embedpress'),
                'label_off'    => __('Hide', 'embedpress'),
                'return_value' => 'yes',
                'default'      => 'yes',
                'condition' => [
                    'pdf_toolbar' => 'yes',
                    'embedpress_pdf_viewer_style' => 'flip-book',
                ],
            ]
        );
        $this->add_control(
            'pdf_bookmark',
            [
                'label'        => __('Bookmark', 'embedpress'),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('Show', 'embedpress'),
                'label_off'    => __('Hide', 'embedpress'),
                'return_value' => 'yes',
                'default'      => 'yes',
                'condition' => [
                    'pdf_toolbar' => 'yes',
                    'embedpress_pdf_viewer_style' => 'flip-book',
                ],
            ]
        );

        $this->add_control(
            'pdf_sound',
            [
                'label'        => __('Flip Sound', 'embedpress'),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('On', 'embedpress'),
                'label_off'    => __('Off', 'embedpress'),
                'return_value' => 'yes',
                'default'      => 'yes',
                'condition' => [
                    'embedpress_pdf_viewer_style' => 'flip-book',
                ],
            ]
        );

        $this->add_control(
            'pdf_flipbook_rtl',
            [
                'label'        => sprintf(__('RTL Page Flip %s', 'embedpress'), $this->pro_text),
                'description'  => __('Reverse the page-turn direction so the flipbook opens and flips from right to left.', 'embedpress'),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('On', 'embedpress'),
                'label_off'    => __('Off', 'embedpress'),
                'return_value' => 'yes',
                'default'      => '',
                'classes'      => $this->pro_class,
                'condition' => [
                    'embedpress_pdf_viewer_style' => 'flip-book',
                ],
            ]
        );

        $this->add_control(
            'pdf_flipbook_highlight_links',
            [
                'label'        => __('Highlight Links', 'embedpress'),
                'description'  => __('Show a colored background behind hyperlinks in the flipbook.', 'embedpress'),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('On', 'embedpress'),
                'label_off'    => __('Off', 'embedpress'),
                'return_value' => 'yes',
                'default'      => '',
                'condition' => [
                    'embedpress_pdf_viewer_style' => 'flip-book',
                ],
            ]
        );

        $this->add_control(
            'pdf_flipbook_highlight_color',
            [
                'label'      => __('Highlight Color', 'embedpress'),
                'type'       => Controls_Manager::COLOR,
                'default'    => 'rgba(255, 255, 0, 0.1)',
                'condition'  => [
                    'embedpress_pdf_viewer_style'    => 'flip-book',
                    'pdf_flipbook_highlight_links'   => 'yes',
                ],
            ]
        );


        $this->add_control(
            'pdf_presentation_mode',
            [
                'label'        => __('PDF Presentation Mode', 'embedpress'),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('Show', 'embedpress'),
                'label_off'    => __('Hide', 'embedpress'),
                'return_value' => 'yes',
                'default'      => 'yes',
                'condition' => [
                    'pdf_toolbar' => 'yes',
                ],
            ]
        );
        $this->add_control(
            'pdf_lazyload',
            [
                'label'        => __('Lazy Load', 'embedpress'),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('Yes', 'embedpress'),
                'label_off'    => __('No', 'embedpress'),
                'return_value' => 'yes',
                'default'      => '',
                'condition' => [
                    'pdf_toolbar' => 'yes',
                ],
            ]
        );

        $this->add_control(
            'pdf_text_copy',
            [
                'label'        => sprintf(__('Copy Text %s', 'embedpress'), $this->pro_text),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('Show', 'embedpress'),
                'label_off'    => __('Hide', 'embedpress'),
                'return_value' => 'yes',
                'default'      => 'yes',
                'classes'     => $this->pro_class,
                'condition' => [
                    'pdf_toolbar' => 'yes',
                    'embedpress_pdf_viewer_style' => 'modern',
                ],
            ]
        );

        $this->add_control(
            'add_text',
            [
                'label'        => sprintf(__('Add Text', 'embedpress')),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('Show', 'embedpress'),
                'label_off'    => __('Hide', 'embedpress'),
                'return_value' => 'yes',
                'default'      => 'yes',
                'condition' => [
                    'pdf_toolbar' => 'yes',
                    'embedpress_pdf_viewer_style' => 'modern',
                ],
            ]
        );
        $this->add_control(
            'draw',
            [
                'label'        => sprintf(__('Draw %s', 'embedpress'), $this->pro_text),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('Show', 'embedpress'),
                'label_off'    => __('Hide', 'embedpress'),
                'return_value' => 'yes',
                'default'      => 'yes',
                'classes'     => $this->pro_class,
                'condition' => [
                    'pdf_toolbar' => 'yes',
                    'embedpress_pdf_viewer_style' => 'modern',
                ],
            ]
        );

        $this->add_control(
            'add_image',
            [
                'label'        => __('Add Image', 'embedpress'),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('Show', 'embedpress'),
                'label_off'    => __('Hide', 'embedpress'),
                'return_value' => 'yes',
                'default'      => 'yes',
                'condition' => [
                    'pdf_toolbar' => 'yes',
                    'embedpress_pdf_viewer_style' => 'modern',
                ],
            ]
        );
        $this->add_control(
            'pdf_rotate_access',
            [
                'label'        => __('Rotation', 'embedpress'),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('Show', 'embedpress'),
                'label_off'    => __('Hide', 'embedpress'),
                'return_value' => 'yes',
                'default'      => 'yes',
                'condition' => [
                    'pdf_toolbar' => 'yes',
                    'embedpress_pdf_viewer_style' => 'modern',
                ],
            ]
        );

        $this->add_control(
            'pdf_details',
            [
                'label'        => __('Properties', 'embedpress'),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('Show', 'embedpress'),
                'label_off'    => __('Hide', 'embedpress'),
                'return_value' => 'yes',
                'default'      => 'yes',
                'condition' => [
                    'pdf_toolbar' => 'yes',
                    'embedpress_pdf_viewer_style' => 'modern',
                ],
            ]
        );

        $this->add_control(
            'selection_tool',
            [
                'label'        => sprintf(__('Default Selection Tool %s', 'embedpress'), $this->pro_text),
                'type' => \Elementor\Controls_Manager::SELECT,
                'options' => [
                    '0' => esc_html__('Text Tool', 'embedpress'),
                    '1' => esc_html__('Hand Tool', 'embedpress'),
                ],
                'default' => '0',
                'classes'     => $this->pro_class,

            ]
        );

        $this->add_control(
            'scrolling',
            [
                'label'        => sprintf(__('Default Scrolling %s', 'embedpress'), $this->pro_text),
                'type' => \Elementor\Controls_Manager::SELECT,
                'options' => [
                    '-1' => esc_html__('Page Scrolling', 'embedpress'),
                    '0'  => esc_html__('Vertical Scrolling', 'embedpress'),
                    '1'  => esc_html__('Horizontal Scrolling', 'embedpress'),
                    '2'  => esc_html__('Wrapped Scrolling', 'embedpress'),
                ],
                'default' => '0',
                'classes'     => $this->pro_class,
            ]
        );

        $this->add_control(
            'spreads',
            [
                'label' => esc_html__('Default Spreads', 'embedpress'),
                'type' => \Elementor\Controls_Manager::SELECT,
                'options' => [
                    '0' => esc_html__('No Spreads', 'embedpress'),
                    '1'  => esc_html__('Odd Spreads', 'embedpress'),
                    '2'  => esc_html__('Even Spreads', 'embedpress'),
                ],
                'default' => '-1',
                'condition'   => [
                    'scrolling!' => '1',
                ],
            ]
        );

        $this->end_controls_section();

        // Watermark Controls Section
        $this->start_controls_section(
            'embedpress_pdf_watermark_section',
            [
                'label' => __('Watermark', 'embedpress'),
            ]
        );

        $this->add_control(
            'embedpress_watermark_text',
            [
                'label' => sprintf(__('Watermark Text %s', 'embedpress'), $this->pro_text),
                'type' => \Elementor\Controls_Manager::TEXT,
                'default' => '',
                'placeholder' => __('e.g. CONFIDENTIAL', 'embedpress'),
                'classes' => $this->pro_class,
            ]
        );

        $this->add_control(
            'embedpress_watermark_style',
            [
                'label' => __('Watermark Style', 'embedpress'),
                'type' => \Elementor\Controls_Manager::SELECT,
                'options' => [
                    'center' => __('Center Diagonal', 'embedpress'),
                    'tiled' => __('Tiled / Repeated', 'embedpress'),
                ],
                'default' => 'center',
                'condition' => defined('EMBEDPRESS_SL_ITEM_SLUG') ? ['embedpress_watermark_text!' => ''] : [],
                'classes' => $this->pro_class,
            ]
        );

        $this->add_control(
            'embedpress_watermark_font_size',
            [
                'label' => __('Font Size (px)', 'embedpress'),
                'type' => \Elementor\Controls_Manager::NUMBER,
                'default' => 48,
                'min' => 10,
                'max' => 200,
                'condition' => defined('EMBEDPRESS_SL_ITEM_SLUG') ? ['embedpress_watermark_text!' => ''] : [],
                'classes' => $this->pro_class,
            ]
        );

        $this->add_control(
            'embedpress_watermark_color',
            [
                'label' => __('Color', 'embedpress'),
                'type' => \Elementor\Controls_Manager::COLOR,
                'default' => '#000000',
                'global' => [
                    'default' => Global_Colors::COLOR_PRIMARY,
                ],
                'condition' => defined('EMBEDPRESS_SL_ITEM_SLUG') ? ['embedpress_watermark_text!' => ''] : [],
                'classes' => $this->pro_class,
            ]
        );

        $this->add_control(
            'embedpress_watermark_opacity',
            [
                'label' => __('Opacity (%)', 'embedpress'),
                'type' => \Elementor\Controls_Manager::NUMBER,
                'default' => 15,
                'min' => 1,
                'max' => 100,
                'condition' => defined('EMBEDPRESS_SL_ITEM_SLUG') ? ['embedpress_watermark_text!' => ''] : [],
                'classes' => $this->pro_class,
            ]
        );

        $this->end_controls_section();

        do_action( 'extend_elementor_controls', $this, '_pdf_', $this->pro_text, $this->pro_class);
        $this->init_performance_controls();
        $this->init_stats_controls();

    }

    private function render_lightbox_thumbnail($url, $settings, $client_id)
    {
        \EmbedPress\Core\AssetManager::enqueue_pdf_lightbox_assets();
        $viewerStyle = $settings['embedpress_pdf_viewer_style'] ?? 'modern';
        $maxWidth = $settings['embedpress_elementor_document_width']['size'] . $settings['embedpress_elementor_document_width']['unit'];
        $customThumb = !empty($settings['embedpress_pdf_lightbox_thumbnail']['url']) ? $settings['embedpress_pdf_lightbox_thumbnail']['url'] : '';

        // Fall back to WP's upload-time PDF poster so the browser does not have
        // to fetch the whole document to draw a preview (FB #84167).
        if (empty($customThumb)) {
            $customThumb = Helper::get_pdf_poster_url($url);
        }
        $align = $settings['embedpress_pdf_lightbox_align'] ?? 'left';

        $alignStyle = '';
        if ($align === 'center') {
            $alignStyle = 'text-align: center;';
        } elseif ($align === 'right') {
            $alignStyle = 'text-align: right;';
        }

        // Generate base64 viewer params (reuse getParamData but extract just the base64 key)
        $paramString = $this->getParamData($settings);
        $viewerParams = '';
        if (preg_match('/key=(.+)$/', $paramString, $matches)) {
            $viewerParams = $matches[1];
        }

        $pdfTitle = Helper::get_file_title($url);
        $stats_attrs = $this->get_stats_optout_attrs($settings);
        ?>
        <div class="embedpress-document-embed ose-document ep-doc-<?php echo esc_attr(md5('embedpress-pdf-' . $client_id)); ?>"
             style="max-width: <?php echo esc_attr($maxWidth); ?>; <?php echo esc_attr($alignStyle); ?>"
             data-emid="<?php echo esc_attr('embedpress-pdf-' . $client_id); ?>"
             data-embed-type="PDF"<?php echo $stats_attrs; // phpcs:ignore -- attrs are pre-escaped in helper ?>>
            <div class="ep-pdf-thumbnail-card" style="display:inline-block;text-align:center;max-width:100%;cursor:pointer;">
                <div class="ep-pdf-thumbnail-wrap"
                     style="position:relative;display:inline-block;max-width:100%;"
                     data-pdf-url="<?php echo esc_url(Helper::get_viewer_pdf_url($url)); ?>"
                     data-viewer-style="<?php echo esc_attr($viewerStyle); ?>"
                     data-viewer-params="<?php echo esc_attr($viewerParams); ?>">
                    <div class="ep-pdf-thumbnail-inner" style="position:relative;display:inline-block;max-width:100%;background:#fff;border-radius:4px;overflow:hidden;">
                        <?php if (!empty($customThumb)): ?>
                            <img class="ep-pdf-thumbnail-custom" src="<?php echo esc_url($customThumb); ?>" alt="<?php echo esc_attr($pdfTitle); ?>" style="display:block;max-width:100%;height:auto;" />
                        <?php else: ?>
                            <canvas class="ep-pdf-thumbnail-canvas"
                                    data-pdf-url="<?php echo esc_url(Helper::get_viewer_pdf_url($url)); ?>"
                                    data-loading="true"
                                    style="display:block;max-width:100%;height:auto;min-height:280px;min-width:200px;"></canvas>
                        <?php endif; ?>
                        <div class="ep-pdf-thumbnail-overlay" style="position:absolute;inset:0;display:flex;align-items:center;justify-content:center;pointer-events:none;">
                            <div class="ep-pdf-thumbnail-icon-circle">
                                <svg width="24" height="24" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path fill="#333" d="M8 5v14l11-7z"/></svg>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
        <?php
    }

    private function render_trigger_element($url, $settings, $client_id, $mode)
    {
        \EmbedPress\Core\AssetManager::enqueue_pdf_lightbox_assets();
        $viewerStyle = $settings['embedpress_pdf_viewer_style'] ?? 'modern';
        $triggerText = Helper::get_pdf_trigger_text($settings['embedpress_pdf_trigger_text'] ?? '');

        $paramString = $this->getParamData($settings);
        $viewerParams = '';
        if (preg_match('/key=(.+)$/', $paramString, $matches)) {
            $viewerParams = $matches[1];
        }
        $stats_attrs = $this->get_stats_optout_attrs($settings);
        ?>
        <div class="embedpress-document-embed ose-document ep-doc-<?php echo esc_attr(md5('embedpress-pdf-' . $client_id)); ?>"
             data-emid="<?php echo esc_attr('embedpress-pdf-' . $client_id); ?>"
             data-embed-type="PDF"<?php echo $stats_attrs; // phpcs:ignore -- attrs are pre-escaped in helper ?>>
            <div class="ep-pdf-thumbnail-wrap"
                 data-pdf-url="<?php echo esc_url(Helper::get_viewer_pdf_url($url)); ?>"
                 data-viewer-style="<?php echo esc_attr($viewerStyle); ?>"
                 data-viewer-params="<?php echo esc_attr($viewerParams); ?>">
                <span class="ep-pdf-trigger ep-pdf-trigger--<?php echo esc_attr($mode); ?>"><?php echo esc_html($triggerText); ?></span>
            </div>
        </div>
        <?php
    }

    private function is_pdf($url)
    {
        return Helper::is_pdf_url($url);
    }

    public function render()
    {
        $settings = $this->get_settings();
        // Printed into inline styles; keep only plain numbers/units.
        foreach (['embedpress_elementor_document_width', 'embedpress_elementor_document_height'] as $key) {
            if (isset($settings[$key])) {
                $settings[$key] = Helper::sanitize_elementor_dimension($settings[$key]);
            }
        }
        // Widgets saved with the old 600% default (#522): a percentage width above 100% means "full width".
        if (
            isset($settings['embedpress_elementor_document_width']['unit'], $settings['embedpress_elementor_document_width']['size'])
            && $settings['embedpress_elementor_document_width']['unit'] === '%'
            && (float) $settings['embedpress_elementor_document_width']['size'] > 100
        ) {
            $settings['embedpress_elementor_document_width']['size'] = 100;
        }

		Helper::get_enable_settings_data_for_scripts($settings);

        $is_editor_view = Plugin::$instance->editor->is_edit_mode();
        $url = $this->get_file_url();

        if (
            $settings['embedpress_pdf_type'] === 'url'
            && !empty($settings['__dynamic__']['embedpress_pdf_file_link'])
        ) {
            // ACF / Toolset / JetEngine dynamic-tag resolution has been a free
            // capability of this widget since ddb2e1efe (Jun 2024) — do NOT
            // Pro-gate it. The newer Gutenberg block / shortcode "Dynamic
            // Source" flow is gated separately in
            // EmbedPressBlockRenderer::apply_dynamic_source and
            // Shortcode::parseContent.
            $resolved = DynamicFieldResolver::resolve_elementor_dynamic($settings['__dynamic__']['embedpress_pdf_file_link']);
            if ($resolved === '') {
                // The resolver above is supplied by Pro and returns '' on a
                // free install (or with Pro older than 3.10.0). Fall back to
                // Elementor's own dynamic-tag rendering so ACF URL, Toolset,
                // JetEngine and Post Custom Field tags keep working on free.
                $display = $this->get_settings_for_display('embedpress_pdf_file_link');
                $resolved = !empty($display['url']) ? esc_url_raw($display['url']) : '';
            }
            if ($resolved !== '') {
                $url = $resolved;
            }
        }

        $client_id = $this->get_id();

        $this->_render($url, $settings, $client_id, $is_editor_view);
        Helper::get_source_data(md5($this->get_id()).'_eb_elementor', $url, 'elementor_source_data', 'elementor_temp_source_data');
    }


    public function getParamData($settings){
        $urlParamData = array(
            'themeMode' => $settings['embedpress_theme_mode'],
            'toolbar' => 'true',
            'position' =>  $settings['pdf_toolbar_position'],
            'presentation' => !empty($settings['pdf_presentation_mode']) ? 'true' : 'false',
            'lazyLoad' => !empty($settings['pdf_lazyload']) ? 'true' : 'false',
            'download' => 'true',
            'copy_text' => 'true',
            'add_text' => !empty($settings['add_text']) ? 'true' : 'false',
            'draw' => 'true',
            'add_image' => !empty($settings['add_image'])  ? 'true' : 'false',
            'pdf_rotation' => !empty($settings['pdf_rotate_access'])  ? 'true' : 'false',
            'pdf_details' => !empty($settings['pdf_details'])  ? 'true' : 'false',
            'zoom_in' => !empty($settings['pdf_zoom_in'])  ? 'true' : 'false',
            'zoom_out' => !empty($settings['pdf_zoom_out'])  ? 'true' : 'false',
            'fit_view' => !empty($settings['pdf_fit_view'])  ? 'true' : 'false',
            'bookmark' => !empty($settings['pdf_bookmark'])  ? 'true' : 'false',
            'sound' => !empty($settings['pdf_sound'])  ? 'true' : 'false',
            'flipbook_toolbar_position' => !empty($settings['flipbook_toolbar_position'])  ? $settings['flipbook_toolbar_position'] : 'bottom',
            'flipbook_rtl' => 'false',
            'flipbook_highlight_links' => !empty($settings['pdf_flipbook_highlight_links']) && $settings['pdf_flipbook_highlight_links'] === 'yes' ? 'true' : 'false',
            'flipbook_highlight_color' => !empty($settings['pdf_flipbook_highlight_color']) ? esc_attr($settings['pdf_flipbook_highlight_color']) : '',
            'selection_tool' => '0',
            'scrolling' => '-1',
            'spreads' => isset($settings['spreads']) ? esc_attr($settings['spreads']) : '-1',
            'pageNumber' => !empty($settings['embedpress_pdf_page_number']) ? absint($settings['embedpress_pdf_page_number']) : 1,
            'watermark_text' => '',
            'watermark_font_size' => '48',
            'watermark_color' => '#000000',
            'watermark_opacity' => '15',
            'watermark_style' => 'center',

        );

        // Pro-controlled keys above hold their defaults; see Helper::pdf_viewer_params().
        $urlParamData = Helper::pdf_viewer_params($urlParamData, $settings, 'elementor');
        $urlParamData['ext'] = \EmbedPress\Includes\Classes\Helper::pdf_viewer_extensions($urlParamData);

        $custom_color = Helper::get_elementor_global_color($settings, 'embedpress_pdf_custom_color');

        if($settings['embedpress_theme_mode'] == 'custom') {
            $urlParamData['customColor'] = $custom_color;
        }

        // http_build_query() percent-encodes every value, so the query is plain ASCII and needs no mbstring.
        if($settings['embedpress_pdf_viewer_style'] == 'flip-book'){
            return "&key=" . base64_encode(http_build_query($urlParamData));
        }

        return "#key=" . base64_encode(http_build_query($urlParamData));

    }

    public function _render($url, $settings, $id, $is_editor_view = false)
    {

        $custom_color = Helper::get_elementor_global_color($settings, 'embedpress_pdf_custom_color');

        $unitoption = 'emebedpress-unit-px';
        if($settings['embedpress_elementor_document_width']['unit'] === '%'){
            $unitoption = 'emebedpress-unit-percent';
        }
        $client_id = $id;
        $id = 'embedpress-pdf-' . $id;
        $hash_pass = hash('sha256', wp_salt(32) . md5($settings['embedpress_pdf_lock_content_password']));

        $dimension = '';

        $password_correct = isset($_COOKIE['password_correct_' . $client_id]) ? sanitize_text_field($_COOKIE['password_correct_' . $client_id]) : '';

        if(empty($settings['embedpress_pdf_lock_content']) || empty($settings['embedpress_pdf_lock_content_password']) || ($hash_pass === $password_correct)){
            $dimension = "width: {$settings['embedpress_elementor_document_width']['size']}{$settings['embedpress_elementor_document_width']['unit']}!important;height: {$settings['embedpress_elementor_document_height']['size']}px;";
        }

        $content_protection_class = 'ep-content-protection-enabled';
        $content_locked_class = 'ep-content-locked';
		if(empty($settings['embedpress_pdf_lock_content']) || empty($settings['embedpress_pdf_lock_content_password']) || $hash_pass === $password_correct) {
            $content_locked_class = '';
			$content_protection_class = 'ep-content-protection-disabled';
		}

        $pass_hash_key = md5($settings['embedpress_pdf_lock_content_password']);
        // Generate content ID for analytics tracking
        $content_id = md5($url . 'pdf-elementor');

        // Track PDF widget usage for analytics
        $this->track_pdf_widget_usage($settings, $url, $content_id);

        $pdf_render_attrs = [
            'class'     => ['embedpress-embed-document-pdf', esc_attr($id)],
            'data-emid' => esc_attr($id),
            // 'data-embedpress-content' => esc_attr($content_id),
            'data-embed-type' => 'PDF'
        ];
        // Per-embed override for the engagement-stats badge (default = off).
        // Explicit on/off lets the per-embed toggle win over the global option.
        $pdf_render_attrs['data-ep-views'] = (isset($settings['embedpress_pdf_show_view_count']) && $settings['embedpress_pdf_show_view_count'] === 'yes') ? 'on' : 'off';
        $pdf_render_attrs['data-ep-downloads'] = (isset($settings['embedpress_pdf_show_download_count']) && $settings['embedpress_pdf_show_download_count'] === 'yes') ? 'on' : 'off';
        // Saved badge position marker; free always places the badge below,
        // alternative placements are applied by Pro.
        $pdf_position = isset($settings['embedpress_pdf_count_position']) ? (string) $settings['embedpress_pdf_count_position'] : 'below';
        if ($pdf_position !== 'below') {
            $pdf_render_attrs['data-ep-count-position'] = $pdf_position;
        }
        $this->add_render_attribute('embedpres-pdf-render', $pdf_render_attrs);
        // data-download / data-copy hold their defaults; see Helper::pdf_viewer_params().
        $this->add_render_attribute('embedpress-document', Helper::pdf_viewer_params([
            'class' => ['embedpress-document-embed', 'ep-doc-' . md5($id), 'ose-document', $unitoption, $content_locked_class ],
            'data-thememode' => isset($settings['embedpress_theme_mode']) ? esc_attr($settings['embedpress_theme_mode']) : '',
            'data-customcolor' => isset($custom_color) ? esc_attr($custom_color) : '',
            'data-toolbar' => isset($settings['pdf_toolbar']) ? esc_attr($settings['pdf_toolbar']) : '',
            'data-toolbar-position' => isset($settings['pdf_toolbar_position']) ? esc_attr($settings['pdf_toolbar_position']) : 'top',
            'data-open' => 'no', // Assuming 'no' is a static value, no need to sanitize
            'data-presentation-mode' => isset($settings['pdf_presentation_mode']) ? esc_attr($settings['pdf_presentation_mode']) : '',
            'data-download' => 'yes',
            'data-copy' => 'yes',
            'data-add-image' => isset($settings['add_image']) ? esc_attr($settings['add_image']) : '',
            'data-rotate' => isset($settings['pdf_rotate_access']) ? esc_attr($settings['pdf_rotate_access']) : '',
            'data-details' => isset($settings['pdf_details']) ? esc_attr($settings['pdf_details']) : '',
            'data-id' => $id, // Assuming $id is safe, no need to sanitize
            'data-selection-tool' => isset($settings['selection_tool']) ? esc_attr($settings['selection_tool']) : '0',
            'data-scrolling' => isset($settings['scrolling']) ? esc_attr($settings['scrolling']) : '-1',
            'data-spreads' => isset($settings['spreads']) ? esc_attr($settings['spreads']) : '-1',
        ], $settings, 'elementor_wrapper'));

        $embed_settings =  [];
		$embed_settings['customThumbnail'] = !empty($settings['embedpress_pdf_content_share_custom_thumbnail']['url']) ? esc_url($settings['embedpress_pdf_content_share_custom_thumbnail']['url']) : '';

        $embed_settings['customTitle'] = !empty($settings['embedpress_pdf_content_title']) ? sanitize_text_field($settings['embedpress_pdf_content_title']) : Helper::get_file_title($url);

        $embed_settings['customDescription'] = !empty($settings['embedpress_pdf_content_descripiton']) ? sanitize_text_field($settings['embedpress_pdf_content_descripiton']) : Helper::get_file_title($url);

        $embed_settings['sharePosition'] = !empty($settings['embedpress_pdf_content_share_position']) ? sanitize_text_field($settings['embedpress_pdf_content_share_position']) : 'right';

         // Add social share platform settings
		$embed_settings['shareFacebook'] = !empty($settings['embedpress_pdf_share_facebook']) ? true : false;
		$embed_settings['shareTwitter'] = !empty($settings['embedpress_pdf_share_twitter']) ? true : false;
		$embed_settings['sharePinterest'] = !empty($settings['embedpress_pdf_share_pinterest']) ? true : false;
		$embed_settings['shareLinkedin'] = !empty($settings['embedpress_pdf_share_linkedin']) ? true : false;

        $embed_settings['lockHeading'] = !empty($settings['embedpress_pdf_lock_content_heading']) ? sanitize_text_field($settings['embedpress_pdf_lock_content_heading']) : '';

        $embed_settings['lockSubHeading'] = !empty($settings['embedpress_pdf_lock_content_sub_heading']) ? sanitize_text_field($settings['embedpress_pdf_lock_content_sub_heading']) : '';

        $embed_settings['lockErrorMessage'] = !empty($settings['embedpress_pdf_lock_content_error_message']) ? sanitize_text_field($settings['embedpress_pdf_lock_content_error_message']) : '';

        $embed_settings['passwordPlaceholder'] = !empty($settings['embedpress_pdf_password_placeholder']) ? sanitize_text_field($settings['embedpress_pdf_password_placeholder']) : '';

        $embed_settings['submitButtonText'] = !empty($settings['embedpress_pdf_submit_button_text']) ? sanitize_text_field($settings['embedpress_pdf_submit_button_text']) : '';

        $embed_settings['submitUnlockingText'] = !empty($settings['embedpress_pdf_submit_Unlocking_text']) ? sanitize_text_field($settings['embedpress_pdf_submit_Unlocking_text']) : '';

        $embed_settings['enableFooterMessage'] = !empty($settings['embedpress_pdf_enable_footer_message']) ? sanitize_text_field($settings['embedpress_pdf_enable_footer_message']) : '';

        $embed_settings['footerMessage'] = !empty($settings['embedpress_pdf_lock_content_footer_message']) ? sanitize_text_field($settings['embedpress_pdf_lock_content_footer_message']) : '';

        $embed_settings['userRole'] = !empty($settings['embedpress_pdf_select_roles']) ? $settings['embedpress_pdf_select_roles'] : [];

		$embed_settings['protectionMessage'] = !empty($settings['embedpress_pdf_protection_message']) ? $settings['embedpress_pdf_protection_message'] : '';


        if($settings['embedpress_elementor_document_width']['unit'] === '%'){
			$width_class = ' ep-percentage-width';
		}
		else{
			$width_class = 'ep-fixed-width';
		}
		$content_share_class = '';
		$share_position_class = '';
		$share_position = isset($settings['embedpress_pdf_content_share_position']) ? $settings['embedpress_pdf_content_share_position'] : 'right';

		if(!empty($settings['embedpress_pdf_content_share'])) {
			$content_share_class = 'ep-content-share-enabled';
			$share_position_class = 'ep-share-position-'.$share_position;
		}

        $adsAtts = '';

		if (!empty($settings['adManager'])) {
			$ad = base64_encode(json_encode($settings)); // Using WordPress JSON encoding function
			$adsAtts = 'data-sponsored-id="' . esc_attr($client_id) . '" data-sponsored-attrs="' . esc_attr($ad) . '" class="sponsored-mask"';
		}

        // Lightbox mode: render thumbnail instead of inline viewer
        $displayMode = !empty($settings['embedpress_pdf_display_mode']) ? $settings['embedpress_pdf_display_mode'] : 'inline';
        if ($displayMode === 'lightbox' && $url != '' && $this->is_pdf($url) && !$this->is_external_url($url) && empty($content_locked_class)) {
            $this->render_lightbox_thumbnail($url, $settings, $client_id);
            return;
        }
        if (in_array($displayMode, ['button', 'link', 'text']) && $url != '' && $this->is_pdf($url) && !$this->is_external_url($url) && empty($content_locked_class)) {
            $this->render_trigger_element($url, $settings, $client_id, $displayMode);
            return;
        }

        ?>
    <div <?php echo $this->get_render_attribute_string('embedpress-document'); ?> style=" max-width:100%; display: inline-block">

        <?php
            do_action('embedpress_pdf_after_embed',  $settings, $url, $id, $this);

            if ($url != '') {
                $url = esc_url($url);

                if ($this->is_pdf($url) && !$this->is_external_url($url)) {
                    $renderer = Helper::get_pdf_renderer();
                    $src = $renderer . ((strpos($renderer, '?') === false) ? '?' : '&')
                        . 'file=' . urlencode(Helper::get_viewer_pdf_url($url))
                        . '&scrolling=' . $settings['scrolling']
                        . '&selection_tool=' . $settings['selection_tool']
                        . '&spreads=' . $settings['spreads']
                        . $this->getParamData($settings);


                    if (!empty($settings['embedpress_pdf_zoom'])) {
                        $zoom = $settings['embedpress_pdf_zoom'];
                        if ($zoom == 'custom') {
                            if (!empty($settings['embedpress_pdf_zoom_custom'])) {
                                $zoom = $settings['embedpress_pdf_zoom_custom'];
                            } else {
                                $zoom = null;
                            }
                        }
                        if ($zoom) {
                            $src = $src . "&zoom=$zoom";
                        }
                    }

                    if(isset($settings['embedpress_pdf_viewer_style']) && $settings['embedpress_pdf_viewer_style'] === 'modern') {
                        $embed_content = '<iframe title="'.esc_attr(Helper::get_file_title($url)).'" class="embedpress-embed-document-pdf '.esc_attr($id).'" style="'.esc_attr($dimension).'; max-width:100%; display: inline-block" src="'.esc_url($src).'"';
                    }
                    else{
                        $src = urlencode(Helper::get_viewer_pdf_url($url, Helper::get_flipbook_renderer())).$this->getParamData($settings);
                        $renderer = Helper::get_flipbook_renderer();
                        $src_url = $renderer . ((strpos($renderer, '?') === false) ? '?' : '&') . 'file=' . $src;
                        $embed_content = '<iframe title="'.esc_attr(Helper::get_file_title($url)).'" class="embedpress-embed-document-pdf '.esc_attr($id).'" style="'.esc_attr($dimension).'; max-width:100%; display: inline-block" src="'.esc_url($src_url).'"';
                    }


                    $embed_content .= ' '.$this->get_render_attribute_string('embedpres-pdf-render').' frameborder="0"></iframe>';
                    if ($settings['embedpress_pdf_powered_by'] === 'yes') {
                        $embed_content .= sprintf('<p class="embedpress-el-powered">%s</p>', __('Powered By EmbedPress', 'embedpress'));
                    }

                } else {
                    $embed_content = '<iframe title="'.esc_attr(Helper::get_file_title($url)).'" class="embedpress-embed-document-pdf '.esc_attr($id).'" allowfullscreen="true" mozallowfullscreen="true" webkitallowfullscreen="true" style="'.esc_attr($dimension).'; max-width:100%;" src="'.esc_url($url).'"';
                    $embed_content .= ' '.$this->get_render_attribute_string('embedpres-pdf-render').'></iframe>';

                    if ($settings['embedpress_pdf_powered_by'] === 'yes') {
                        $embed_content .= sprintf('<p class="embedpress-el-powered">%s</p>', __('Powered By EmbedPress', 'embedpress'));
                    }
                }

                ?>

                <div <?php echo $adsAtts; ?>>

                    <div id="ep-elementor-content-<?php echo esc_attr( $client_id )?>" class="ep-elementor-content <?php if(!empty($settings['embedpress_pdf_content_share'])) : echo esc_attr( 'position-'.$settings['embedpress_pdf_content_share_position'].'-wraper' ); endif; ?> <?php echo  esc_attr($width_class.' '.$content_share_class.' '.$share_position_class.' '.$content_protection_class);  ?>">
                        <div id="<?php echo esc_attr( $this->get_id() ); ?>" class="ep-embed-content-wraper">
                            <?php
                                /**
                                 * Filters the HTML of an Elementor-rendered embed so its iframes can be lazy loaded.
                                 *
                                 * Lazy loading is an EmbedPress Pro feature. Free always renders the
                                 * plain iframe and ignores the widget's `enable_lazy_load` control;
                                 * EmbedPress Pro hooks this filter and swaps iframes for placeholders
                                 * that its own loader script fills in when they scroll into view.
                                 *
                                 * @param string $html     Embed HTML.
                                 * @param array  $settings Elementor widget settings.
                                 * @param array  $context  {
                                 *     @type string $surface   'elementor', 'elementor-pdf', 'elementor-document' or 'elementor-calendar'.
                                 *     @type bool   $is_editor Whether the widget renders inside the Elementor editor.
                                 * }
                                 */
                                $embed_content = apply_filters('embedpress/lazy_load/html', $embed_content, $settings, ['surface' => 'elementor-pdf', 'is_editor' => (bool) $is_editor_view]);

                                $embed = '<div>'.$embed_content.'</div>';

                                $content_id = $client_id;
                                // Content protection: see `embedpress/content_protection/is_locked`
                                // in EmbedPressBlockRenderer::should_display_content(). Free
                                // never locks; the lock UI comes from the actions below.
                                $is_content_locked = Helper::is_content_locked([
                                    'lock_content'       => $settings['embedpress_pdf_lock_content'] ?? '',
                                    'protection_type'    => $settings['embedpress_pdf_protection_type'] ?? '',
                                    'content_password'   => $settings['embedpress_pdf_lock_content_password'] ?? '',
                                    'user_role'          => $embed_settings['userRole'],
                                    'protection_message' => $embed_settings['protectionMessage'],
                                    'client_id'          => $client_id,
                                ], 'elementor_pdf');
                                if (!$is_content_locked) {
                                    if(!empty($settings['embedpress_pdf_content_share'])){
                                        $embed  .= Helper::embed_content_share($content_id, $embed_settings);
                                    }
                                    echo $embed ;

                                } else {
                                    if(!empty($settings['embedpress_pdf_content_share'])){
                                        $embed .= Helper::embed_content_share($content_id, $embed_settings);
                                    }

                                    if (Helper::pro_is_outdated()) {
                                        // Outdated Pro cannot render the lock UI — fail closed.
                                        echo Helper::protection_paused_notice();
                                    } elseif ($settings['embedpress_pdf_protection_type'] == 'password') {
                                        do_action('embedpress/display_password_form', $client_id, $embed, $pass_hash_key, $embed_settings);
                                    } else {
                                        do_action('embedpress/content_protection_content', $client_id, $embed_settings['protectionMessage'],  $embed_settings['userRole']);
                                    }
                                }
                            ?>
                        </div>

                    </div>


                   <?php
                        $isAdEnabled = !empty($settings['adManager']);
						$isContentUnlocked = empty($settings['embedpress_pdf_lock_content']);
                        $isPasswordCorrect = ($hash_pass === $password_correct);

                        if ($isAdEnabled && ($isContentUnlocked || $isPasswordCorrect)) {
                            $embed_content = apply_filters('embedpress/generate_ad_template', $embed_content, $client_id, $settings, 'elementor');
                        }
                    ?>

                </div>
            <?php

            }
        ?>

    </div>

<?php
    }

    private function get_file_url()
    {
        $settings = $this->get_settings();

        if (isset($settings['embedpress_pro_secure_mode']) && $settings['embedpress_pro_secure_mode'] === 'yes') {
            if (!empty($settings['embedpress_pdf_Uploader']['id'])) {
                $attachment_id = $settings['embedpress_pdf_Uploader']['id'];
                if (class_exists('\Embedpress\Pro\Classes\SecureFileHandler')) {
                   $secure_url = \Embedpress\Pro\Classes\SecureFileHandler::get_instance()->ensure_secure_copy($attachment_id);
                   if ($secure_url) {
                       return $secure_url;
                   }
                }
            }
        }

        return $settings['embedpress_pdf_type'] === 'url' ? $settings['embedpress_pdf_file_link']['url'] : $settings['embedpress_pdf_Uploader']['url'];
    }

    protected function is_external_url($url)
    {
        // Same-site PDFs in any letter case, with ?query / #fragment, another
        // scheme or www, and offloaded copies count as local (#523).
        return '' === Helper::get_viewer_pdf_url($url);
    }

    /**
     * Track PDF widget usage for analytics
     *
     * @param array $settings
     * @param string $url
     * @param string $content_id
     * @return void
     */
    private function track_pdf_widget_usage($settings, $url, $content_id)
    {
        // Only track if analytics is enabled and we have the necessary classes
        if (class_exists('EmbedPress\Includes\Classes\Analytics\Analytics_Manager')) {
            if (empty($url)) {
                return;
            }

            $provider_name = 'PDF';

            $tracking_data = [
                'embed_type' => $provider_name,
                'embed_url' => $url,
                'post_id' => get_the_ID(),
                'page_url' => get_permalink(),
                'title' => get_the_title()
            ];

            // Track content creation
            do_action('embedpress_content_embedded', $content_id, 'elementor-pdf', $tracking_data);
        }
    }
}
