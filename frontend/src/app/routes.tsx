import type { RouteObject } from 'react-router'
import { Layout } from '../components/Layout'
import { AuthLayout } from '../features/auth/AuthLayout'
import { RequireUser } from '../features/auth/RequireUser'
import { EmptyPage } from '../pages/EmptyPage'
import { RegisterPage } from '../pages/RegisterPage'
import { SignInPage } from '../pages/SignInPage'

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
      { index: true, element: <EmptyPage title="Home" /> },
      { path: 'store', element: <EmptyPage title="Store" /> },
      { path: 'products/:slug', element: <EmptyPage title="Product" /> },
      { path: 'cart', element: <EmptyPage title="Cart" /> },
      {
        element: <RequireUser />,
        children: [
          { path: 'checkout', element: <EmptyPage title="Checkout" /> },
          { path: 'orders', element: <EmptyPage title="Orders" /> },
          { path: 'orders/:id', element: <EmptyPage title="Order" /> },
          { path: 'pay/:session', element: <EmptyPage title="Payment" /> },
        ],
      },
      { path: '*', element: <EmptyPage title="Page not found" /> },
    ],
  },
]
