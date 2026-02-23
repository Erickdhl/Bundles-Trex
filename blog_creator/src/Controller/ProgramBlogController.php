<?php

//namespace Drupal\blog_creator\Controller;

//use Drupal\Core\Controller\ControllerBase;
//use Symfony\Component\HttpFoundation\RedirectResponse;

/**
 * Redirige /program a /program/add.
 */
//class ProgramBlogController extends ControllerBase {

//  public function redirectToAdd() {
//    return new RedirectResponse('/admin/config/blog-creator/program/add');
//  }

//}

namespace Drupal\blog_creator\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Url;
use Symfony\Component\HttpFoundation\RedirectResponse;

/**
 * Redirige /program al subtab /program/add.
 */
class ProgramBlogController extends ControllerBase {

  public function redirectToAdd() {
    // Usa Url::fromRoute para incluir el subdirectorio base.
    $url = Url::fromRoute('blog_creator.program.list')->toString();
    return new RedirectResponse($url);
  }

}