<?php
namespace core; // <--- THÊM DÒNG NÀY

/**
 * Lớp Router - Phân tích URL và gọi Controller
 */
class Router
{
    protected $routes = [];
    protected $params = [];

    /**
     * Thêm một định tuyến vào bảng định tuyến
     */
    public function add($method, $uri, $controllerAction)
    {
        $this->routes[strtoupper($method)][$uri] = $controllerAction;
    }
    
    public function get($uri, $controllerAction)
    {
        $this->add('GET', $uri, $controllerAction);
    }
    
    public function post($uri, $controllerAction)
    {
        $this->add('POST', $uri, $controllerAction);
    }

    /**
     * Phân tích URL và gọi đến controller/action tương ứng
     */
    public function dispatch($uri)
    {
        $method = $_SERVER['REQUEST_METHOD'];
        $uri = trim($uri, '/');
        
        if (isset($this->routes[$method][$uri])) {
            $controllerAction = explode('@', $this->routes[$method][$uri]);
            
            $controllerName = 'controllers\\' . $controllerAction[0];
            $methodName = $controllerAction[1];

            if (class_exists($controllerName)) {
                $controllerInstance = new $controllerName();
                if (method_exists($controllerInstance, $methodName)) {
                    $controllerInstance->$methodName();
                } else {
                    echo "Method {$methodName} not found in controller {$controllerName}";
                }
            } else {
                echo "Controller class {$controllerName} not found";
            }
        } else {
            // Handle 404 Not Found error
            echo "404 Not Found - No route matched for URI: /{$uri}";
        }
    }
}
