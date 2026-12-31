<?php

namespace App\Support;

use Exception;

class ApiException extends Exception
{
    public function __construct(string $message, public int $status)
    {
        parent::__construct($message);
    }

    public function render($request)
    {
        if ($this->status === 401 && ! $request->routeIs('login.submit')) {
            $request->session()->invalidate();

            return redirect()->route('login')->with('error', $this->getMessage());
        }

        // Form dikembalikan beserta isiannya supaya tidak perlu mengetik ulang.
        if (! $request->isMethod('get')) {
            return back()->withInput($request->except('password', 'current', 'new'))
                ->with('error', $this->getMessage());
        }

        $status = in_array($this->status, [403, 404, 503]) ? $this->status : 500;

        return response()->view('problem', ['message' => $this->getMessage()], $status);
    }

    public function report(): bool
    {
        return true; // kesalahan isian tidak perlu masuk log
    }
}
