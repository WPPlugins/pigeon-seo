<?php
/**
 * SEO Analyzer Class
 * 
 * Calculates SEO score based on title, description, and focus keyword.
 * 
 * @package SEOPigeon
 * @since 1.1.5
 */

if (!defined('ABSPATH')) exit;

class SEOPigeon_SEO_Analyzer {
    
    /**
     * Analyze SEO and return score data
     * 
     * @param int $post_id Post ID
     * @param string $title SEO title
     * @param string $desc Meta description
     * @param string $keyword Focus keyword
     * @return array Score data with score, status, status_text, issues
     */
    public static function analyze($post_id, $title, $desc, $keyword) {
        $score = 0;
        $issues = [];

        /*
         * Scoring formula (matches field indicators and JS in meta-box-template.php):
         *   title 50–70 chars   → +33
         *   desc  150–180 chars → +33
         *   keyword set         → +34
         *   max = 100
         */

        // Title: 50–70 chars (33 points)
        $title_len = strlen($title);
        if ($title_len >= 50 && $title_len <= 70) {
            $score += 33;
        } else {
            $issues[] = $title_len === 0 ? 'Missing SEO title' : 'SEO title length not optimal (50–70 chars)';
        }

        // Description: 150–180 chars (33 points)
        $desc_len = strlen($desc);
        if ($desc_len >= 150 && $desc_len <= 180) {
            $score += 33;
        } else {
            $issues[] = $desc_len === 0 ? 'Missing meta description' : 'Meta description length not optimal (150–180 chars)';
        }

        // Focus keyword present (34 points)
        if (!empty(trim($keyword))) {
            $score += 34;
        } else {
            $issues[] = 'Focus keyword not set';
        }

        $final_score = min($score, 100);

        // Bands and wording match Premium's panel: Good / Fair / Poor.
        if ($final_score >= 67) {
            $status      = 'good';
            $status_text = 'Good';
        } elseif ($final_score >= 34) {
            $status      = 'medium';
            $status_text = 'Fair';
        } else {
            $status      = 'poor';
            $status_text = 'Poor';
        }
        
        return [
            'score' => $final_score,
            'status' => $status,
            'status_text' => $status_text,
            'issues' => $issues
        ];
    }
    
    /**
     * Get SEO score for a post
     * 
     * @param int $post_id
     * @return array
     */
    public static function get_post_score($post_id) {
        $title = get_post_meta($post_id, '_seopigeon_title', true);
        $desc = get_post_meta($post_id, '_seopigeon_description', true);
        $keyword = get_post_meta($post_id, '_seopigeon_focus_keyword', true);
        
        return self::analyze($post_id, $title, $desc, $keyword);
    }
}
