import { createBrowserRouter, Navigate } from "react-router";
import { HomePage, InfoPage, LoginPage, PublicLayout, RegisterPage } from "./Public";
import { PortalPage } from "./Portal";

export const router = createBrowserRouter([
  {
    path: "/",
    Component: PublicLayout,
    children: [
      { index: true, Component: HomePage },
      { path: "profil", element: <InfoPage type="profil" /> },
      { path: "cara-daftar", element: <InfoPage type="cara" /> },
      { path: "harga-acuan", element: <InfoPage type="harga" /> },
      { path: "kontak", element: <InfoPage type="kontak" /> },
    ],
  },
  { path: "/masuk", Component: LoginPage },
  { path: "/daftar", Component: RegisterPage },
  { path: "/portal/:role/:page", Component: PortalPage },
  { path: "/portal/:role", element: <Navigate to="dashboard" replace /> },
  { path: "*", element: <Navigate to="/" replace /> },
]);
