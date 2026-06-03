<?php
class LegalController extends Controller {
    public function mentions(): void {
        $this->view('legal/mentions');
    }
    public function cgv(): void {
        $this->view('legal/cgv');
    }
}
