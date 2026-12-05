<?php

global $router;

$router->map(
    'GET', '/api/v1/users/[i:id]',
    /**
     * Output the user information as JSON.
     *
     * @param string $id User id captured from the URL (digits only)
     *
     * @return void
     */
    function (string $id): void {
        echo getUserJson($id);
    }
);
