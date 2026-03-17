<?php
class Pagination {
    public static function render($total_records, $records_per_page, $current_page, $url) {
        $total_pages = ceil($total_records / $records_per_page);
        
        if ($total_pages <= 1) return '';
        
        $html = '<nav><ul class="pagination justify-content-center">';
        
        // Previous button
        $prev_page = $current_page - 1;
        $html .= '<li class="page-item ' . ($current_page <= 1 ? 'disabled' : '') . '">';
        $html .= '<a class="page-link" href="' . $url . '?page=' . $prev_page . '">Previous</a>';
        $html .= '</li>';
        
        // Page numbers
        for ($i = 1; $i <= $total_pages; $i++) {
            $active = ($i == $current_page) ? 'active' : '';
            $html .= '<li class="page-item ' . $active . '">';
            $html .= '<a class="page-link" href="' . $url . '?page=' . $i . '">' . $i . '</a>';
            $html .= '</li>';
        }
        
        // Next button
        $next_page = $current_page + 1;
        $html .= '<li class="page-item ' . ($current_page >= $total_pages ? 'disabled' : '') . '">';
        $html .= '<a class="page-link" href="' . $url . '?page=' . $next_page . '">Next</a>';
        $html .= '</li>';
        
        $html .= '</ul></nav>';
        
        return $html;
    }
}
?>