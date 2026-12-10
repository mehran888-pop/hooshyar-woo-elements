<?php
namespace Hooshyar\WooElements;

if (!defined('ABSPATH')) {
    exit;
}

abstract class Abstract_Widget extends \Elementor\Widget_Base {
    public function get_categories() {
        return ['hyw-elements'];
    }

    public function get_style_depends() {
        return [Assets::STYLE];
    }

    public function get_script_depends() {
        return [Assets::SCRIPT];
    }

    protected function register_section_controls($default_title) {
        $this->start_controls_section('hyw_section_content', [
            'label' => __('عنوان بخش', 'hooshyar-woo-elements'),
            'tab' => \Elementor\Controls_Manager::TAB_CONTENT,
        ]);
        $this->add_control('show_section_header', [
            'label' => __('نمایش عنوان و توضیح', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::SWITCHER,
            'return_value' => 'yes',
            'default' => 'yes',
        ]);
        $this->add_control('section_title', [
            'label' => __('عنوان', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::TEXT,
            'default' => $default_title,
            'label_block' => true,
            'condition' => ['show_section_header' => 'yes'],
        ]);
        $this->add_control('section_subtitle', [
            'label' => __('توضیح کوتاه', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::TEXTAREA,
            'rows' => 2,
            'condition' => ['show_section_header' => 'yes'],
        ]);
        $this->add_control('section_title_tag', [
            'label' => __('تگ عنوان', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::SELECT,
            'options' => ['h2' => 'H2', 'h3' => 'H3', 'h4' => 'H4'],
            'default' => 'h2',
            'condition' => ['show_section_header' => 'yes'],
        ]);
        $this->end_controls_section();
    }

    protected function register_common_style_controls() {
        $this->start_controls_section('hyw_section_style', [
            'label' => __('ظاهر عمومی', 'hooshyar-woo-elements'),
            'tab' => \Elementor\Controls_Manager::TAB_STYLE,
        ]);
        $this->add_control('hyw_accent_color', [
            'label' => __('رنگ تأکیدی', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::COLOR,
            'default' => '#b8894f',
            'selectors' => ['{{WRAPPER}} .hyw-widget' => '--hyw-accent: {{VALUE}};'],
        ]);
        $this->add_control('hyw_surface_color', [
            'label' => __('رنگ سطح کارت', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::COLOR,
            'default' => '#ffffff',
            'selectors' => ['{{WRAPPER}} .hyw-widget' => '--hyw-surface: {{VALUE}};'],
        ]);
        $this->add_group_control(\Elementor\Group_Control_Typography::get_type(), [
            'name' => 'hyw_widget_typography',
            'label' => __('تایپوگرافی', 'hooshyar-woo-elements'),
            'selector' => '{{WRAPPER}} .hyw-widget',
        ]);
        $this->end_controls_section();
    }

    protected function open_widget($modifier = '') {
        $classes = trim('hyw-widget ' . $modifier);
        echo '<section class="' . esc_attr($classes) . '" dir="rtl">';
    }

    protected function render_section_header($settings, $fallback_title) {
        if (($settings['show_section_header'] ?? 'yes') !== 'yes') {
            return;
        }

        $title = trim((string) ($settings['section_title'] ?? $fallback_title));
        $subtitle = trim((string) ($settings['section_subtitle'] ?? ''));
        if ($title === '' && $subtitle === '') {
            return;
        }

        $tag = $settings['section_title_tag'] ?? 'h2';
        if (!in_array($tag, ['h2', 'h3', 'h4'], true)) {
            $tag = 'h2';
        }

        echo '<header class="hyw-section-heading">';
        echo '<div class="hyw-section-heading__copy">';
        if ($title !== '') {
            echo '<' . $tag . ' class="hyw-section-heading__title">' . esc_html($title) . '</' . $tag . '>';
        }
        if ($subtitle !== '') {
            echo '<p class="hyw-section-heading__subtitle">' . esc_html($subtitle) . '</p>';
        }
        echo '</div><span class="hyw-section-heading__mark" aria-hidden="true"></span></header>';
    }

    protected function render_empty_state($message) {
        echo '<div class="hyw-empty-state" role="status"><span class="hyw-empty-state__mark" aria-hidden="true"></span><p>' . esc_html($message) . '</p></div>';
    }

    protected function setting_int($settings, $key, $default, $min, $max) {
        $value = $settings[$key] ?? $default;
        if (is_array($value)) {
            $value = $value['size'] ?? $default;
        }
        return min($max, max($min, absint($value)));
    }

    protected function selected_ids($value) {
        if (!is_array($value)) {
            $value = ($value === '' || $value === null) ? [] : [$value];
        }
        return array_values(array_filter(array_map('absint', $value)));
    }

    protected function term_options($taxonomy, $hide_empty = false) {
        if (!taxonomy_exists($taxonomy)) {
            return [];
        }
        $terms = get_terms([
            'taxonomy' => $taxonomy,
            'hide_empty' => $hide_empty,
            'number' => 250,
            'orderby' => 'name',
            'order' => 'ASC',
        ]);
        if (is_wp_error($terms) || !$terms) {
            return [];
        }
        $options = [];
        foreach ($terms as $term) {
            $options[(string) $term->term_id] = $term->name;
        }
        return $options;
    }
}
