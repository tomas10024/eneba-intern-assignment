import type { RouteObject } from 'react-router'
import { Layout } from '../components/Layout'
import { RequireUser } from '../features/auth/RequireUser'
import { EmptyPage } from '../pages/EmptyPage'

export const routes: RouteObject[] = [
  {
    element: <Layout />,
    children: [
      { index: true, element: <EmptyPage title="Home" /> },
      { path: 'store', element: <EmptyPage title="Store" /> },
      { path: 'products/:slug', element: <EmptyPage title="Product" /> },
      { path: 'cart', element: <EmptyPage title="Cart" /> },
      { path: 'login', element: <EmptyPage title="Sign in" /> },
      { path: 'register', element: <EmptyPage title="Create account" /> },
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
