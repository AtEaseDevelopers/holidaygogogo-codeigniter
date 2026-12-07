<?php
defined('BASEPATH') OR exit('No direct script access allowed');

final class MonthlySalesV2Engine
{
    private $directory;

    public function __construct()
    {
        $this->directory = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR) . '/hggg-sales-v2-' . bin2hex(random_bytes(16));
        if (!mkdir($this->directory, 0700)) {
            throw new RuntimeException('Report workspace is unavailable.');
        }
    }

    public function __destruct()
    {
        if (!is_dir($this->directory)) { return; }
        $files = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($this->directory, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($files as $file) {
            if ($file->isDir() && !$file->isLink()) {
                rmdir($file->getPathname());
            } else {
                unlink($file->getPathname());
            }
        }
        rmdir($this->directory);
    }

    public function path($name)
    {
        return $this->directory . '/' . $name;
    }

    public function write($name, $contents)
    {
        if (file_put_contents($this->path($name), $contents) !== strlen($contents)) {
            throw new RuntimeException('Could not prepare report input.');
        }
    }

    public function read($name)
    {
        if (!is_file($this->path($name))) {
            throw new RuntimeException('The report engine returned no result.');
        }
        return file_get_contents($this->path($name));
    }

    public function run($script, array $arguments, $timeout = 30)
    {
        $node = $script === 'compare.mjs';
        $key = $node ? 'MONTHLY_SALES_NODE' : 'MONTHLY_SALES_PYTHON';
        $binary = getenv($key) ?: (function_exists('get_env') ? get_env($key) : null) ?: ($node ? 'node' : 'python3');
        return $this->execute(array_merge(array($binary, APPPATH . 'third_party/monthly_sales_v2/' . $script), $arguments), $timeout);
    }

    public function pdfBrowser()
    {
        $configured = getenv('MONTHLY_SALES_CHROME') ?: (function_exists('get_env') ? get_env('MONTHLY_SALES_CHROME') : null);
        $candidates = $configured ? array($configured) : array(
            '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',
            '/usr/bin/chromium', '/usr/bin/chromium-browser', '/usr/bin/google-chrome', '/usr/local/bin/chromium',
        );
        foreach ($candidates as $binary) {
            if (is_file($binary) && is_executable($binary)) {
                return $binary;
            }
        }
        return null;
    }

    public function renderDashboardPdf($browser, $html, $letterhead = null)
    {
        $this->write('report.html', $html);
        $this->renderPdfFile($browser, 'report.html', 'report.pdf');
        if ($letterhead !== null) {
            $this->write('letterhead.html', $letterhead);
            $this->renderPdfFile($browser, 'letterhead.html', 'letterhead.pdf');
            require_once FCPATH . 'vendor/autoload.php';
            $pdf = new \setasign\Fpdi\Fpdi();
            $pdf->SetAutoPageBreak(false);
            if ($pdf->setSourceFile($this->path('letterhead.pdf')) !== 1) {
                throw new RuntimeException('The company letterhead must fit within the reserved PDF header.');
            }
            $header = $pdf->importPage(1);
            $pageCount = $pdf->setSourceFile($this->path('report.pdf'));
            for ($page = 1; $page <= $pageCount; $page++) {
                $content = $pdf->importPage($page);
                $size = $pdf->getTemplateSize($content);
                $pdf->AddPage($size['orientation'], array($size['width'], $size['height']));
                $pdf->useTemplate($content);
                $pdf->useTemplate($header, 0, 0, $size['width']);
            }
            $pdf->Output('F', $this->path('report.pdf'));
        }
        $pdf = $this->read('report.pdf');
        if (strncmp($pdf, '%PDF-', 5) !== 0) {
            throw new RuntimeException('The browser did not produce a valid report PDF.');
        }
        return $pdf;
    }

    private function renderPdfFile($browser, $input, $output)
    {
        $exit = $this->execute(array(
            $browser, '--headless', '--disable-gpu', '--no-first-run',
            '--disable-background-networking', '--disable-component-update', '--no-pdf-header-footer',
            '--user-data-dir=' . $this->path('browser'),
            '--print-to-pdf=' . $this->path($output),
            'file://' . $this->path($input),
        ), 45);
        if ($exit !== 0) {
            throw new RuntimeException('The browser could not render the report PDF.');
        }
    }

    private function execute(array $command, $timeout)
    {
        $process = proc_open('exec ' . implode(' ', array_map('escapeshellarg', $command)), array(
            0 => array('file', '/dev/null', 'r'),
            1 => array('file', '/dev/null', 'w'),
            2 => array('file', '/dev/null', 'w'),
        ), $pipes);
        if (!is_resource($process)) {
            throw new RuntimeException('Could not start the report engine.');
        }
        $deadline = microtime(true) + $timeout;
        do {
            $status = proc_get_status($process);
            if (!$status['running']) {
                $exit = $status['exitcode'];
                $closed = proc_close($process);
                return $exit < 0 ? $closed : $exit;
            }
            usleep(50000);
        } while (microtime(true) < $deadline);
        proc_terminate($process, 9);
        proc_close($process);
        throw new RuntimeException('Report calculation timed out.');
    }
}
