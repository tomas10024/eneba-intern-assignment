import type { RouteObject } from 'react-router'
import { Layout } from '../components/Layout'
import { AuthLayout } from '../features/auth/AuthLayout'
import { RequireUser } from '../features/auth/RequireUser'
import { CartPage } from '../pages/CartPage'
import { CheckoutPage } from '../pages/CheckoutPage'
import { NotFoundPage } from '../pages/NotFoundPage'
import { HomePage } from '../pages/HomePage'
import { OrderPage } from '../pages/OrderPage'
import { OrdersPage } from '../pages/OrdersPage'
import { PayPage } from '../pages/PayPage'
import { ProductPage } from '../pages/ProductPage'
import { RegisterPage } from '../pages/RegisterPage'
import { SignInPage } from '../pages/SignInPage'
import { StorePage } from '../pages/StorePage'

export const routes: RouteObject[] = [
  {
    element: <AuthLayout />,
    children: [
      { path: 'login', element: <SignInPage /> },
      { path: 'register', element: <RegisterPage /> },
    ],
  },
  {
    element: <Layout />,
    children: [
      { index: true, element: <HomePage /> },
      { path: 'store', element: <StorePage /> },
      { path: 'products/:slug', element: <ProductPage /> },
      { path: 'cart', element: <CartPage /> },
      {
        element: <RequireUser />,
        children: [
          { path: 'checkout', element: <CheckoutPage /> },
          { path: 'orders', element: <OrdersPage /> },
          { path: 'orders/:id', element: <OrderPage /> },
          { path: 'pay/:session', element: <PayPage /> },
        ],
      },
      { path: '*', element: <NotFoundPage title="Page not found" /> },
    ],
  },
]
